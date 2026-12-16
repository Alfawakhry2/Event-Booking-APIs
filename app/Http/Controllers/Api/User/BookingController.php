<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookingService
    ) {}

    public function index(Request $request)
    {
        $bookings = Booking::where('user_id', $request->user()->id)
            ->with('event.category')
            ->latest()
            ->paginate(10);

        return BookingResource::collection($bookings);
    }

    public function store(BookingRequest $request)
    {
        $data = $request->validated();

        $booking = $this->bookingService->create(
            $request->user()->id,
            $data['event_id'],
            $data['quantity']
        );

        return new BookingResource($booking->load('event.category'));
    }

    public function show(Request $request, int $id)
    {
        $booking = Booking::where('user_id', $request->user()->id)
            ->with('event.category')
            ->findOrFail($id);

        return new BookingResource($booking);
    }

    public function cancel(Request $request, int $id)
    {
        $booking = Booking::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $booking = $this->bookingService->cancel(
            $booking,
            $request->user()->id
        );

        return new BookingResource($booking->load('event.category'));
    }
}
