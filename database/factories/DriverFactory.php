<?php

namespace Database\Factories;

use App\Models\Carrier;
use App\Models\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Driver> */
class DriverFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'carrier_id' => Carrier::factory(),
            'name' => fake()->name(),
            'phone' => '+2010'.fake()->numerify('########'),
            'capacity' => 40,
            'active' => true,
        ];
    }
}
