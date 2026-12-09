<?php

namespace App\Http\Resources;

use App\Models\Remittance;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Remittance */
class RemittanceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'carrier' => $this->carrier?->code,
            'statement_date' => $this->statement_date?->toDateString(),
            'status' => $this->status,
            'row_count' => (int) $this->row_count,
            'total_collected' => Money::toDecimal($this->total_collected_piastres),
            'total_fee' => Money::toDecimal($this->total_fee_piastres),
            'total_net' => Money::toDecimal($this->total_net_piastres),
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($line) => [
                'shipment_reference' => $line->shipment_reference,
                'collected' => Money::toDecimal($line->collected_piastres),
                'fee' => Money::toDecimal($line->fee_piastres),
                'net' => Money::toDecimal($line->net_piastres),
                'variance' => Money::toDecimal($line->variance_piastres),
                'match_status' => $line->match_status->value,
                'resolved' => $line->isResolved(),
            ])->all()),
        ];
    }
}
