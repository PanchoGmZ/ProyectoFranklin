<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Vehicle> */
class VehicleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('R-####'),
            'brand' => fake()->randomElement(['Toyota', 'Nissan']),
            'model' => fake()->randomElement(['Hiace', 'Civilian']),
            'passenger_capacity' => 7,
            'is_active' => true,
        ];
    }
}
