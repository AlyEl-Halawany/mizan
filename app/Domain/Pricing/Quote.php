<?php

namespace App\Domain\Pricing;

use App\Models\Tariff;

final readonly class Quote
{
    /**
     * @param  array<string, int|string>  $breakdown
     */
    public function __construct(
        public int $baseFeePiastres,
        public int $weightFeePiastres,
        public int $codFeePiastres,
        public int $insuranceFeePiastres,
        public int $totalPiastres,
        public int $billableKg,
        public Tariff $tariff,
    ) {}

    /** @return array<string, int|string> */
    public function toArray(): array
    {
        return [
            'base_fee_piastres' => $this->baseFeePiastres,
            'weight_fee_piastres' => $this->weightFeePiastres,
            'cod_fee_piastres' => $this->codFeePiastres,
            'insurance_fee_piastres' => $this->insuranceFeePiastres,
            'total_piastres' => $this->totalPiastres,
            'billable_kg' => $this->billableKg,
            'tariff_id' => $this->tariff->id,
            'tariff_name' => $this->tariff->name,
            'zone_id' => (int) $this->tariff->zone_id,
        ];
    }
}
