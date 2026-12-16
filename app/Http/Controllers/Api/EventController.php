<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    // public function index()
    // {
    //     $events = Event::with('category')
    //         ->where('status', 'published')
    //         ->latest()
    //         ->paginate(10);

    //     return EventResource::collection($events);
    // }

    // then make it with filters

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'category_id' => 'nullable|integer|exists:categories,id',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $events = Event::query()
            ->with('category')
            ->where('status', 'published')

            ->when(isset($filters['search']), function ($query) use ($filters) {
                $query->where(function ($query) use ($filters) {
                    $query->where('name', 'like', '%' . $filters['search'] . '%')
                        ->orWhere('description', 'like', '%' . $filters['search'] . '%');
                });
            })

            ->when(isset($filters['category_id']), function ($query) use ($filters) {
                $query->where('category_id', $filters['category_id']);
            })

            ->when(isset($filters['min_price']), function ($query) use ($filters) {
                $query->where('price', '>=', $filters['min_price']);
            })

            ->when(isset($filters['max_price']), function ($query) use ($filters) {
                $query->where('price', '<=', $filters['max_price']);
            })

            ->latest()
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return EventResource::collection($events);
    }

    // public function show(Event $event)
    // {
    //     if ($event->status !== 'published') {
    //         return response()->json([
    //             'message' => 'Event not found'
    //         ], 404);
    //     }

    //     return new EventResource(
    //         $event->load('category')
    //     );
    // }

    public function show($id)
    {
        $event = Event::find($id);

        if (!$event || $event->status !== 'published') {
            return response()->json([
                'message' => 'Event Not Exist'
            ], 404);
        }

        return new EventResource(
            $event->load('category')
        );
    }
}
