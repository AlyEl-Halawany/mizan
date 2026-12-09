<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Database\Factories\DriverFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    /** @use HasFactory<DriverFactory> */
    use HasFactory;

    protected $fillable = [
        'carrier_id',
        'name',
        'phone',
        'capacity',
        'active',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** @return BelongsTo<Carrier, $this> */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    /** @return HasMany<Shipment, $this> */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function openLoad(): int
    {
        return $this->shipments()
            ->whereNotIn('status', [
                ShipmentStatus::Delivered->value,
                ShipmentStatus::Returned->value,
                ShipmentStatus::Cancelled->value,
            ])
            ->count();
    }

    public function hasCapacity(): bool
    {
        return $this->openLoad() < $this->capacity;
    }
}
