<?php

namespace Database\Factories;

use App\Models\Seat;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Seat> */
class SeatFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['vehicle_id' => Vehicle::factory(), 'code' => fake()->unique()->bothify('P-####'), 'is_sellable' => true];
    }
}
