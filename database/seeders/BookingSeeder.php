<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BookingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // get all users with role that has role user
        $users = User::where('role', 'user')->get();
        // loop in each event one by one
        //
        Event::all()->each(function ($event) use ($users) {
            DB::transaction(function () use ($event, $users) {
                $quantity = 2;
                Booking::factory()->create([
                    'user_id' => $users->random()->id,
                    'event_id' => $event->id,
                    'quantity' => $quantity,
                    'total_price' => $event->price * $quantity,
                ]);
                $event->decrement('available_seats', $quantity);
            });
        });
    }
}
