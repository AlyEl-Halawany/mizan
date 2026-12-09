<?php

namespace App\Http\Resources;

use App\Models\ShipmentEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ShipmentEvent */
class ShipmentEventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'from' => $this->from_status?->value,
            'to' => $this->to_status->value,
            'reason' => $this->reason,
            'actor' => $this->actor_type->value,
            'occurred_at' => $this->occurred_at?->toIso8601String(),
        ];
    }
}
