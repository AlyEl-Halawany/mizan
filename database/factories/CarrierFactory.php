<?php

namespace Database\Factories;

use App\Models\Carrier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Carrier> */
class CarrierFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' Logistics',
            'code' => Str::upper(Str::random(6)),
            'api_base_url' => 'https://carrier.test/api',
            'webhook_secret' => Str::random(40),
            'active' => true,
        ];
    }
}
