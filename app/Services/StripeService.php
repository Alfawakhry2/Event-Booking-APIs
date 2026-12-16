<?php

namespace App\Services;

use App\Models\Booking;
use Stripe\Checkout\Session;
use Stripe\StripeClient;

class StripeService
{
    private StripeClient $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
    }

    public function createCheckout(Booking $booking): Session
    {
        // total_price is cast to decimal:2 in Booking.
        $amount = (int) str_replace('.', '', $booking->total_price);

        return $this->stripe->checkout->sessions->create([
            'mode' => 'payment',
            'allowed_payment_method_types' => ['card'],
            'adaptive_pricing' => ['enabled' => false],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'usd',
                    'unit_amount' => $amount,
                    'product_data' => [
                        'name' => 'Booking #' . $booking->id,
                    ],
                ],
                'quantity' => 1,
            ]],
            'metadata' => [
                'integration' => 'event_booking',
                'booking_id' => (string) $booking->id,
                'checkout_key' => $booking->stripe_checkout_key,
            ],
            'expires_at' => $booking->stripe_checkout_started_at
                ->copy()->addHour()->timestamp,
            'success_url' => rtrim(config('app.url'), '/') . '/payment/success'
                . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => rtrim(config('app.url'), '/') . '/payment/cancel',
        ], [
            'idempotency_key' => $booking->stripe_checkout_key,
        ]);
    }

    public function retrieveCheckout(string $sessionId): Session
    {
        return $this->stripe->checkout->sessions->retrieve($sessionId);
    }
}
