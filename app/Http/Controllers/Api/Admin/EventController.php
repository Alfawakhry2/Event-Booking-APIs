<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::with('category')
            ->latest()
            ->paginate(10);

        return EventResource::collection($events);
    }

    public function store(EventRequest $request)
    {
        $data = $request->validated();

        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')
                ->store('events', 'public');

            if ($data['image'] === false) {
                return response()->json([
                    'message' => 'Image upload failed'
                ], 500);
            }
        }

        $data['available_seats'] = $data['capacity'];

        try {
            $event = Event::create($data);
        } catch (\Throwable $e) {

            if (isset($data['image'])) {
                Storage::disk('public')->delete($data['image']);
            }

            throw $e;
        }

        return new EventResource($event->load('category'));
    }

    public function show(Event $event)
    {
        return new EventResource(
            $event->load('category')
        );
    }

    public function update(EventRequest $request, Event $event)
    {
        $data = $request->validated();

        unset($data['image']);

        $newImage = null;
        $oldImage = null;

        DB::beginTransaction();

        try {
            $event = Event::lockForUpdate()->findOrFail($event->id);

            $reservedSeats = $event->capacity - $event->available_seats;

            if ($data['capacity'] < $reservedSeats) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Invalid capacity'
                ], 422);
            }

            $data['available_seats'] = $data['capacity'] - $reservedSeats;

            if ($request->hasFile('image')) {
                $oldImage = $event->image;
                $newImage = $request->file('image')->store('events', 'public');

                if ($newImage === false) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Image upload failed'
                    ], 500);
                }
                $data['image'] = $newImage;
            }

            $event->update($data);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($newImage) {
                Storage::disk('public')->delete($newImage);
            }
            throw $e;
        }

        if ($oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return new EventResource($event->load('category'));
    }

    public function destroy(Event $event)
    {
        if ($event->bookings()->exists()) {
            return response()->json([
                'message' => 'Event has related bookings'
            ], 409);
        }
        $image = $event->image;
        $event->delete();
        if ($image) {
            Storage::disk('public')->delete($image);
        }
        return response()->json([
            'message' => 'Event deleted successfully'
        ], 200);
    }
}
