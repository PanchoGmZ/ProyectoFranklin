<?php

namespace Database\Factories;

use App\Models\Departure;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Departure> */
class DepartureFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['route_id' => TransportRoute::factory(), 'vehicle_id' => Vehicle::factory(), 'departs_at' => now()->addDay(), 'fare_minor' => 15000, 'status' => 'draft'];
    }
}
