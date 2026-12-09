<?php

namespace App\Domain\Shipments;

use App\Domain\Pricing\PricingService;
use App\Enums\ActorType;
use App\Enums\ShipmentStatus;
use App\Exceptions\DomainRuleViolation;
use App\Models\Carrier;
use App\Models\Merchant;
use App\Models\OutboxMessage;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Models\Zone;
use App\Support\Auditor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipmentCreator
{
    public function __construct(private readonly PricingService $pricing) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(
        Merchant $merchant,
        Carrier $carrier,
        Zone $zone,
        array $data,
        ActorType $actorType = ActorType::ApiKey,
        ?string $actorId = null,
    ): Shipment {
        $weight = (int) ($data['weight_g'] ?? 0);
        $cod = (int) ($data['cod_amount_piastres'] ?? 0);
        $declared = (int) ($data['declared_value_piastres'] ?? 0);
        $insured = (bool) ($data['insured'] ?? false);

        if ($weight <= 0) {
            throw new DomainRuleViolation('A shipment must weigh more than zero grams.');
        }

        if ($cod < 0 || $declared < 0) {
            throw new DomainRuleViolation('Amounts on a shipment cannot be negative.');
        }

        $quote = $this->pricing->quote($merchant, $zone, $weight, $cod, $declared, $insured);

        return DB::transaction(function () use ($merchant, $carrier, $zone, $data, $quote, $actorType, $actorId) {
            $shipment = Shipment::create([
                'merchant_id' => $merchant->id,
                'carrier_id' => $carrier->id,
                'zone_id' => $zone->id,
                'tariff_id' => $quote->tariff->id,
                'reference' => $this->uniqueReference($merchant),
                'status' => ShipmentStatus::Created->value,
                'recipient_name' => $data['recipient_name'],
                'recipient_phone' => $data['recipient_phone'],
                'recipient_phone_alt' => $data['recipient_phone_alt'] ?? null,
                'address_line' => $data['address_line'],
                'city' => $data['city'],
                'governorate' => $data['governorate'],
                'weight_g' => (int) $data['weight_g'],
                'cod_amount_piastres' => (int) ($data['cod_amount_piastres'] ?? 0),
                'declared_value_piastres' => (int) ($data['declared_value_piastres'] ?? 0),
                'insured' => (bool) ($data['insured'] ?? false),
                'fee_breakdown' => $quote->toArray(),
                'total_fee_piastres' => $quote->totalPiastres,
                'price_locked_at' => now(),
                'scheduled_pickup_date' => $data['scheduled_pickup_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            ShipmentEvent::create([
                'shipment_id' => $shipment->id,
                'from_status' => null,
                'to_status' => ShipmentStatus::Created->value,
                'actor_type' => $actorType->value,
                'actor_id' => $actorId,
                'occurred_at' => now(),
                'created_at' => now(),
            ]);

            OutboxMessage::create([
                'merchant_id' => $merchant->id,
                'shipment_id' => $shipment->id,
                'type' => 'carrier.book_shipment',
                'payload' => ['shipment_id' => $shipment->id, 'reference' => $shipment->reference],
                'available_at' => now(),
            ]);

            Auditor::record(
                action: 'shipment.created',
                subject: $shipment,
                changes: ['reference' => $shipment->reference, 'total_fee_piastres' => $shipment->total_fee_piastres],
                merchantId: $merchant->id,
                actorType: $actorType,
                actorId: $actorId,
            );

            return $shipment;
        });
    }

    private function uniqueReference(Merchant $merchant): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $reference = 'MZ'.now()->format('ymd').'-'.Str::upper(Str::random(5));

            if (! Shipment::query()->where('merchant_id', $merchant->id)->where('reference', $reference)->exists()) {
                return $reference;
            }
        }

        throw new DomainRuleViolation('Could not allocate a unique shipment reference.');
    }
}
