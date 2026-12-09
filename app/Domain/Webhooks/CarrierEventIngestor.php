<?php

namespace App\Domain\Webhooks;

use App\Domain\Shipments\ShipmentStateMachine;
use App\Enums\ActorType;
use App\Enums\CarrierEventStatus;
use App\Enums\ShipmentStatus;
use App\Exceptions\DomainRuleViolation;
use App\Exceptions\InvalidTransition;
use App\Models\Carrier;
use App\Models\CarrierEvent;
use App\Models\Shipment;

/**
 * Applies carrier status webhooks. Every inbound event is stored before it is
 * interpreted, so a rejected or duplicated event is still auditable.
 */
class CarrierEventIngestor
{
    /** Carrier vocabulary mapped onto the platform lifecycle. */
    private const STATUS_MAP = [
        'picked_up' => ShipmentStatus::PickedUp,
        'in_transit' => ShipmentStatus::InTransit,
        'out_for_delivery' => ShipmentStatus::OutForDelivery,
        'delivered' => ShipmentStatus::Delivered,
        'delivery_failed' => ShipmentStatus::Failed,
        'returned' => ShipmentStatus::Returned,
    ];

    public function __construct(private readonly ShipmentStateMachine $stateMachine) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{event: CarrierEvent, duplicate: bool}
     */
    public function handle(Carrier $carrier, array $payload): array
    {
        $externalId = (string) ($payload['event_id'] ?? '');

        if ($externalId === '') {
            throw new DomainRuleViolation('Carrier event is missing an event id.');
        }

        $existing = CarrierEvent::query()
            ->where('carrier_id', $carrier->id)
            ->where('external_event_id', $externalId)
            ->first();

        if ($existing instanceof CarrierEvent) {
            return ['event' => $existing, 'duplicate' => true];
        }

        $event = CarrierEvent::create([
            'carrier_id' => $carrier->id,
            'external_event_id' => $externalId,
            'event_type' => (string) ($payload['type'] ?? 'unknown'),
            'payload' => $payload,
            'signature_valid' => true,
            'status' => CarrierEventStatus::Received->value,
            'received_at' => now(),
        ]);

        $this->apply($event);

        return ['event' => $event->refresh(), 'duplicate' => false];
    }

    private function apply(CarrierEvent $event): void
    {
        $payload = $event->payload;
        $shipment = $this->resolveShipment($event, $payload);

        if (! $shipment instanceof Shipment) {
            $this->quarantine($event, 'No shipment matches this event.');

            return;
        }

        $event->shipment_id = $shipment->id;

        $target = self::STATUS_MAP[(string) ($payload['type'] ?? '')] ?? null;

        if ($target === null) {
            $this->quarantine($event, 'Unknown carrier event type ['.$event->event_type.'].');

            return;
        }

        try {
            $this->stateMachine->transition(
                shipment: $shipment,
                to: $target,
                actorType: ActorType::Carrier,
                actorId: $event->carrier->code,
                reason: isset($payload['reason']) ? (string) $payload['reason'] : null,
                meta: ['carrier_event_id' => $event->external_event_id],
            );
        } catch (InvalidTransition $exception) {
            $this->quarantine($event, $exception->getMessage());

            return;
        }

        $event->status = CarrierEventStatus::Applied->value;
        $event->processed_at = now();
        $event->save();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolveShipment(CarrierEvent $event, array $payload): ?Shipment
    {
        $tracking = $payload['tracking_number'] ?? null;

        if (is_string($tracking) && $tracking !== '') {
            $shipment = Shipment::query()
                ->where('carrier_id', $event->carrier_id)
                ->where('carrier_tracking_number', $tracking)
                ->first();

            if ($shipment instanceof Shipment) {
                return $shipment;
            }
        }

        $reference = $payload['shipment_reference'] ?? null;

        if (is_string($reference) && $reference !== '') {
            return Shipment::query()
                ->where('carrier_id', $event->carrier_id)
                ->where('reference', $reference)
                ->first();
        }

        return null;
    }

    private function quarantine(CarrierEvent $event, string $reason): void
    {
        $event->status = CarrierEventStatus::Quarantined->value;
        $event->error = $reason;
        $event->processed_at = now();
        $event->save();
    }
}
