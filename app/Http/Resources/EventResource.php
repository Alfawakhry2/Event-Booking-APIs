<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'location' => $this->location,
            'start_date' => $this->start_date->format('Y-m-d H:i:s'),
            'end_date' => $this->end_date->format('Y-m-d H:i:s'),
            'capacity' => $this->capacity,
            'available_seats' => $this->available_seats,
            'price' => $this->price,
            'status' => $this->status,

            'category' => new CategoryResource(
                $this->whenLoaded('category')
            ),

            'image' => $this->image
                ? asset('storage/' . $this->image)
                : null,
        ];
    }
}
