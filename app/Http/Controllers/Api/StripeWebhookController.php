<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $secret = config('services.stripe.webhook_secret');

        if (!$secret) {
            return response()->json(['message' => 'Webhook not configured'], 503);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                $request->header('Stripe-Signature', ''),
                $secret
            );
        } catch (\UnexpectedValueException | SignatureVerificationException $e) {
            return response()->json(['message' => 'Invalid webhook'], 400);
        }

        if (!in_array($event->type, [
            'checkout.session.completed',
            'checkout.session.expired',
        ], true)) {
            return response()->json(['received' => true]);
        }

        $session = $event->data->object;

        if (($session->metadata->integration ?? null) !== 'event_booking') {
            return response()->json(['received' => true]);
        }

        // Educational project: accept only sandbox events.
        if ($event->livemode || $session->mode !== 'payment') {
            return response()->json(['message' => 'Unexpected payment mode'], 400);
        }

        $booking = Booking::where('stripe_checkout_key',
            $session->metadata->checkout_key ?? ''
        )->findOrFail((int) ($session->metadata->booking_id ?? 0));

        DB::transaction(function () use ($booking, $event, $session) {
            $eventModel = Event::lockForUpdate()->findOrFail($booking->event_id);
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);

            $amount = (int) str_replace('.', '', $booking->total_price);

            if ($booking->stripe_checkout_key !==
                    ($session->metadata->checkout_key ?? null) ||
                ($booking->stripe_session_id &&
                    $booking->stripe_session_id !== $session->id) ||
                $session->currency !== 'usd' ||
                $session->amount_total !== $amount) {
                throw new \RuntimeException('Stripe payment mismatch.');
            }

            if ($event->type === 'checkout.session.completed') {
                if ($session->payment_status !== 'paid' ||
                    !is_string($session->payment_intent)) {
                    throw new \RuntimeException('Payment is not confirmed.');
                }

                if ($booking->status === 'confirmed' &&
                    $booking->payment_status === 'success' &&
                    $booking->stripe_payment_intent_id === $session->payment_intent) {
                    return; // Duplicate successful event.
                }

                if ($booking->status !== 'pending' ||
                    $booking->payment_status !== 'pending') {
                    throw new \RuntimeException('Unexpected booking status.');
                }

                $booking->stripe_session_id = $session->id;
                $booking->stripe_payment_intent_id = $session->payment_intent;
                $booking->status = 'confirmed';
                $booking->payment_status = 'success';
                $booking->save();

                // Seats were already reserved by BookingService.
                return;
            }

            if ($session->status !== 'expired' ||
                $session->payment_status !== 'unpaid') {
                throw new \RuntimeException('Unexpected expiry state.');
            }

            if ($booking->status !== 'pending' ||
                $booking->payment_status !== 'pending') {
                return; // Already handled or payment succeeded.
            }

            $booking->stripe_session_id = $session->id;
            $booking->status = 'cancelled';
            $booking->payment_status = 'failed';
            $booking->save();

            $eventModel->increment('available_seats', $booking->quantity);
        });

        return response()->json(['received' => true]);
    }
}
