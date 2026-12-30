<?php

namespace Database\Factories;

use App\Models\Locality;
use App\Models\TransportRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransportRoute> */
class TransportRouteFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['origin_locality_id' => Locality::factory(), 'destination_locality_id' => Locality::factory(), 'is_active' => true];
    }
}
