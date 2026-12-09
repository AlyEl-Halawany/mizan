<?php

namespace App\Domain\Pricing;

use App\Exceptions\TariffNotConfigured;
use App\Models\Merchant;
use App\Models\Tariff;
use App\Models\Zone;
use App\Support\Money;
use Illuminate\Support\Carbon;

class PricingService
{
    /**
     * Price a shipment from the merchant's active tariffs. The zone specific
     * tariff wins over a merchant wide one, and the tightest weight slab wins
     * inside the same zone.
     */
    public function quote(
        Merchant $merchant,
        Zone $zone,
        int $weightGrams,
        int $codPiastres,
        int $declaredValuePiastres = 0,
        bool $insured = false,
        ?Carbon $onDate = null,
    ): Quote {
        $date = ($onDate ?? Carbon::now())->copy()->startOfDay();

        $tariff = $this->resolveTariff($merchant, $zone, $weightGrams, $date);

        $billableKg = max(1, (int) ceil($weightGrams / 1000));
        $weightFee = $tariff->per_kg_piastres * $billableKg;
        $codFee = Money::bps($codPiastres, $tariff->cod_fee_bps);
        $insuranceFee = $insured
            ? Money::bps($declaredValuePiastres, $tariff->insurance_fee_bps)
            : 0;

        return new Quote(
            baseFeePiastres: $tariff->base_fee_piastres,
            weightFeePiastres: $weightFee,
            codFeePiastres: $codFee,
            insuranceFeePiastres: $insuranceFee,
            totalPiastres: $tariff->base_fee_piastres + $weightFee + $codFee + $insuranceFee,
            billableKg: $billableKg,
            tariff: $tariff,
        );
    }

    private function resolveTariff(Merchant $merchant, Zone $zone, int $weightGrams, Carbon $date): Tariff
    {
        $candidates = Tariff::query()
            ->where('merchant_id', $merchant->id)
            ->where('active', true)
            ->where(fn ($query) => $query->whereNull('zone_id')->orWhere('zone_id', $zone->id))
            ->where('effective_from', '<=', $date->toDateString())
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $date->toDateString()))
            ->get()
            ->filter(fn (Tariff $tariff) => $tariff->coversWeight($weightGrams));

        $tariff = $candidates
            ->sortBy([
                fn (Tariff $a, Tariff $b) => ($a->zone_id === null) <=> ($b->zone_id === null),
                fn (Tariff $a, Tariff $b) => $b->min_weight_g <=> $a->min_weight_g,
            ])
            ->first();

        if (! $tariff instanceof Tariff) {
            throw TariffNotConfigured::forZone($zone->code);
        }

        return $tariff;
    }
}
