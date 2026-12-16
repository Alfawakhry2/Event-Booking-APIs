<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function create(int $userId, int $eventId, int $quantity): Booking
    {
        DB::beginTransaction();

        try {
            $event = Event::lockForUpdate()->findOrFail($eventId);

            if ($event->status !== 'published' || $event->start_date <= now()) {
                throw ValidationException::withMessages([
                    'event_id' => 'This event is not available for booking.',
                ]);
            }

            if ($quantity < 1 || $quantity > $event->available_seats) {
                throw ValidationException::withMessages([
                    'quantity' => 'Invalid quantity or not enough seats.',
                ]);
            }

            $totalPrice = round($event->price * $quantity, 2);

            if ($totalPrice > 99999999.99) {
                throw ValidationException::withMessages([
                    'quantity' => 'Booking total exceeds the allowed amount.',
                ]);
            }

            $booking = Booking::create([
                'user_id' => $userId,
                'event_id' => $event->id,
                'quantity' => $quantity,
                'total_price' => $totalPrice,
                'status' => 'pending',
                'payment_status' => 'pending',
            ]);

            $event->decrement('available_seats', $quantity);

            DB::commit();

            return $booking;
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }
    }

    public function cancel(Booking $booking, int $userId): Booking
    {
        DB::beginTransaction();

        try {
            // Lock the event first, then the booking.
            $event = Event::lockForUpdate()->findOrFail($booking->event_id);

            $booking = Booking::where('user_id', $userId)
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (
                $booking->status !== 'pending' ||
                $booking->payment_status === 'success'
            ) {
                throw ValidationException::withMessages([
                    'booking' => 'Only unpaid pending bookings can be cancelled.',
                ]);
            }

            if ($booking->stripe_checkout_key !== null) {
                throw ValidationException::withMessages([
                    'booking' => 'Checkout has started. Wait for payment or expiry.',
                ]);
            }

            $booking->update([
                'status' => 'cancelled',
            ]);

            $event->increment('available_seats', $booking->quantity);

            DB::commit();

            return $booking;
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }
    }
}
