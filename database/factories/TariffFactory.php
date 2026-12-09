<?php

namespace Database\Factories;

use App\Models\Merchant;
use App\Models\Tariff;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Tariff> */
class TariffFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'zone_id' => Zone::factory(),
            'name' => 'Standard tariff',
            'base_fee_piastres' => 4500,
            'per_kg_piastres' => 1200,
            'cod_fee_bps' => 150,
            'insurance_fee_bps' => 100,
            'min_weight_g' => 0,
            'max_weight_g' => 10000,
            'weight_slab_g' => 1000,
            'active' => true,
            'effective_from' => now()->subYear()->toDateString(),
            'effective_to' => null,
        ];
    }
}
