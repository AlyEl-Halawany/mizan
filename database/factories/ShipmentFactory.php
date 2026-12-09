<?php

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Merchant;
use App\Models\Shipment;
use App\Models\Tariff;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Shipment> */
class ShipmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $cod = fake()->numberBetween(0, 12) * 25000;

        return [
            'merchant_id' => Merchant::factory(),
            'carrier_id' => Carrier::factory(),
            'zone_id' => Zone::factory(),
            'tariff_id' => Tariff::factory(),
            'reference' => 'MZ'.now()->format('ymd').'-'.strtoupper(fake()->bothify('#####')),
            'status' => ShipmentStatus::Created->value,
            'recipient_name' => fake()->name(),
            'recipient_phone' => '+2010'.fake()->numerify('########'),
            'address_line' => fake()->streetAddress(),
            'city' => fake()->randomElement(['Cairo', 'Giza', 'Alexandria']),
            'governorate' => fake()->randomElement(['Cairo', 'Giza', 'Alexandria']),
            'weight_g' => fake()->numberBetween(500, 8000),
            'cod_amount_piastres' => $cod,
            'declared_value_piastres' => $cod,
            'insured' => false,
            'fee_breakdown' => [
                'base_fee_piastres' => 4500,
                'weight_fee_piastres' => 2400,
                'cod_fee_piastres' => 375,
                'insurance_fee_piastres' => 0,
                'total_piastres' => 7275,
            ],
            'total_fee_piastres' => 7275,
            'price_locked_at' => now(),
            'carrier_tracking_number' => strtoupper(fake()->bothify('TRK-########')),
            'delivery_attempts' => 0,
        ];
    }

    public function delivered(): static
    {
        return $this->state(fn () => [
            'status' => ShipmentStatus::Delivered->value,
            'picked_up_at' => now()->subDays(2),
            'delivered_at' => now()->subDay(),
        ]);
    }

    public function withStatus(ShipmentStatus $status): static
    {
        return $this->state(fn () => ['status' => $status->value]);
    }
}
