<?php

namespace App\Models;

use App\Enums\MatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RemittanceLine extends Model
{
    protected $fillable = [
        'remittance_id',
        'shipment_id',
        'shipment_reference',
        'collected_piastres',
        'fee_piastres',
        'net_piastres',
        'variance_piastres',
        'match_status',
        'raw',
        'resolved_at',
        'resolution_note',
    ];

    protected function casts(): array
    {
        return [
            'match_status' => MatchStatus::class,
            'raw' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Remittance, $this> */
    public function remittance(): BelongsTo
    {
        return $this->belongsTo(Remittance::class);
    }

    /** @return BelongsTo<Shipment, $this> */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /** @return HasMany<Dispute, $this> */
    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class);
    }

    public function isResolved(): bool
    {
        return $this->resolved_at !== null;
    }
}
