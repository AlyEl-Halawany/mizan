<?php

namespace App\Http\Resources;

use App\Models\Shipment;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Shipment */
class ShipmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'carrier' => $this->carrier?->code,
            'carrier_tracking_number' => $this->carrier_tracking_number,
            'recipient' => [
                'name' => $this->recipient_name,
                'phone' => $this->recipient_phone,
                'address_line' => $this->address_line,
                'city' => $this->city,
                'governorate' => $this->governorate,
            ],
            'parcel' => [
                'weight_g' => (int) $this->weight_g,
                'cod_amount' => Money::toDecimal($this->cod_amount_piastres),
                'declared_value' => Money::toDecimal($this->declared_value_piastres),
                'insured' => (bool) $this->insured,
            ],
            'pricing' => [
                'currency' => 'EGP',
                'total_fee' => Money::toDecimal($this->total_fee_piastres),
                'breakdown' => $this->fee_breakdown,
                'locked_at' => $this->price_locked_at?->toIso8601String(),
            ],
            'delivery_attempts' => (int) $this->delivery_attempts,
            'scheduled_pickup_date' => $this->scheduled_pickup_date?->toDateString(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'timeline' => ShipmentEventResource::collection($this->whenLoaded('events')),
        ];
    }
}
