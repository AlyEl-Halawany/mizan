<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'carrier_id',
        'zone_id',
        'tariff_id',
        'driver_id',
        'reference',
        'status',
        'recipient_name',
        'recipient_phone',
        'recipient_phone_alt',
        'address_line',
        'city',
        'governorate',
        'weight_g',
        'cod_amount_piastres',
        'declared_value_piastres',
        'insured',
        'fee_breakdown',
        'total_fee_piastres',
        'price_locked_at',
        'carrier_tracking_number',
        'scheduled_pickup_date',
        'picked_up_at',
        'delivered_at',
        'cancelled_at',
        'delivery_attempts',
        'last_failure_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'insured' => 'boolean',
            'fee_breakdown' => 'array',
            'price_locked_at' => 'datetime',
            'scheduled_pickup_date' => 'date',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return BelongsTo<Carrier, $this> */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    /** @return BelongsTo<Zone, $this> */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /** @return BelongsTo<Tariff, $this> */
    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /** @return HasMany<ShipmentEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class)->orderBy('occurred_at');
    }

    /** @return HasMany<RemittanceLine, $this> */
    public function remittanceLines(): HasMany
    {
        return $this->hasMany(RemittanceLine::class);
    }

    /** @param Builder<Shipment> $query */
    public function scopeForMerchant(Builder $query, int $merchantId): void
    {
        $query->where('merchant_id', $merchantId);
    }

    /** @param Builder<Shipment> $query */
    public function scopeWithStatus(Builder $query, ShipmentStatus $status): void
    {
        $query->where('status', $status->value);
    }

    public function hasCod(): bool
    {
        return $this->cod_amount_piastres > 0;
    }

    public function ledgerPosted(): bool
    {
        return LedgerEntry::query()->where('shipment_id', $this->id)->exists();
    }

    public function expectedNetToMerchant(): int
    {
        return max(0, $this->cod_amount_piastres - $this->total_fee_piastres);
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }
}
