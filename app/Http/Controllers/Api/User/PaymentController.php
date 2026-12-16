<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;

class PaymentController extends Controller
{
    public function __construct(private StripeService $stripeService) {}

    public function checkout(Request $request, int $id)
    {
        $booking = Booking::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $booking = DB::transaction(function () use ($booking) {
            $event = Event::lockForUpdate()->findOrFail($booking->event_id);
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);

            if (
                $booking->status !== 'pending' ||
                $booking->payment_status !== 'pending'
            ) {
                throw ValidationException::withMessages([
                    'booking' => 'Booking is not payable.',
                ]);
            }

            $amount = (int) str_replace('.', '', $booking->total_price);

            if ($amount < 50 || $amount > 99999999) {
                throw ValidationException::withMessages([
                    'booking' => 'Amount is outside the supported USD range.',
                ]);
            }

            if (!$booking->stripe_checkout_key) {
                if (
                    $event->status !== 'published' ||
                    $event->start_date->lte(now()->addHour())
                ) {
                    throw ValidationException::withMessages([
                        'booking' => 'Event must start more than one hour from now.',
                    ]);
                }

                $booking->stripe_checkout_key = (string) Str::uuid();
                $booking->stripe_checkout_started_at = now();
                $booking->save();
            }

            if (
                !$booking->stripe_session_id &&
                $booking->stripe_checkout_started_at->lte(now()->subMinutes(20))
            ) {
                throw ValidationException::withMessages([
                    'booking' => 'Checkout requires reconciliation. Contact support.',
                ]);
            }

            return $booking;
        });

        // Never hold database locks while calling an external API.
        try {
            if ($booking->stripe_session_id) {
                $session = $this->stripeService->retrieveCheckout(
                    $booking->stripe_session_id
                );
            } else {
                $session = $this->stripeService->createCheckout($booking);
            }
        } catch (ApiErrorException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'stripe_code' => $e->getStripeCode(),
                'status_code' => $e->getHttpStatus(),
            ], 503);
        }

        // Webhook may have been received while the Stripe call was running.
        $booking = DB::transaction(function () use ($booking, $session) {
            $current = Booking::lockForUpdate()->findOrFail($booking->id);

            if (
                $current->stripe_checkout_key !== $booking->stripe_checkout_key ||
                ($current->stripe_session_id &&
                    $current->stripe_session_id !== $session->id)
            ) {
                throw new \RuntimeException('Checkout identity mismatch.');
            }

            $current->stripe_session_id = $session->id;
            $current->save();

            return $current;
        });

        if (
            $booking->status !== 'pending' ||
            $session->status !== 'open' ||
            $session->payment_status !== 'unpaid' ||
            !$session->url
        ) {
            return response()->json([
                'message' => 'Checkout is closed. Check your booking status.',
            ], 409);
        }

        return response()->json([
            'checkout_url' => $session->url,
            'session_id' => $session->id,
        ]);
    }
}
