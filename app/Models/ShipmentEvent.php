<?php

namespace App\Models;

use App\Enums\ActorType;
use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'shipment_id',
        'from_status',
        'to_status',
        'reason',
        'actor_type',
        'actor_id',
        'meta',
        'occurred_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => ShipmentStatus::class,
            'to_status' => ShipmentStatus::class,
            'actor_type' => ActorType::class,
            'meta' => 'array',
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Shipment, $this> */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
