<?php

namespace Database\Factories;

use App\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Zone> */
class ZoneFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $city = fake()->randomElement(['Cairo', 'Giza', 'Alexandria', 'Mansoura', 'Aswan']);

        return [
            'code' => Str::upper(Str::random(7)),
            'name_en' => $city.' zone',
            'name_ar' => 'منطقة '.$city,
            'governorate' => $city,
            'city' => $city,
            'remote' => false,
        ];
    }
}
