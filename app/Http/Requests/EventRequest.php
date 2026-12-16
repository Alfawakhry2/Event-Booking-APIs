<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => [
                'required',
                'integer',
                'exists:categories,id',
            ],

            'name' => 'required|string|max:255',

            'description' => 'nullable|string',

            'location' => 'required|string|max:255',

            'start_date' => 'required|date',

            'end_date' => 'required|date|after:start_date',

            'capacity' => 'required|integer|min:1',

            'available_seats' => 'prohibited',

            'price' => 'required|numeric|min:0|decimal:0,2|max:99999999.99',

            'status' => [
                'required',
                Rule::in([
                    'draft',
                    'published',
                    'cancelled',
                    'completed',
                ]),
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }
}
