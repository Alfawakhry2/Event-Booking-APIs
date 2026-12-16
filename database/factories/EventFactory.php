<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $capacity = fake()->numberBetween(50, 500);
        $startDate = now()->addDays(fake()->numberBetween(5, 30));
        
        return [
            'category_id' => Category::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->paragraph(),
            'location' => fake()->city(),
            'start_date' => $startDate,
            'end_date' => $startDate->copy()->addHours(5),
            'capacity' => $capacity,
            'available_seats' => $capacity,
            'price' => fake()->numberBetween(100, 2000),
            'status' => 'published',
        ];
    }
}
