<?php

namespace App\Models;

use Database\Factories\TariffFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Tariff extends Model
{
    /** @use HasFactory<TariffFactory> */
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'zone_id',
        'name',
        'base_fee_piastres',
        'per_kg_piastres',
        'cod_fee_bps',
        'insurance_fee_bps',
        'min_weight_g',
        'max_weight_g',
        'weight_slab_g',
        'active',
        'effective_from',
        'effective_to',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return BelongsTo<Zone, $this> */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function isActiveOn(Carbon $date): bool
    {
        if (! $this->active) {
            return false;
        }

        if ($this->effective_from->greaterThan($date->copy()->startOfDay())) {
            return false;
        }

        return $this->effective_to === null || ! $this->effective_to->lessThan($date->copy()->startOfDay());
    }

    public function coversWeight(int $grams): bool
    {
        if ($grams < $this->min_weight_g) {
            return false;
        }

        return $this->max_weight_g === null || $grams <= $this->max_weight_g;
    }
}
