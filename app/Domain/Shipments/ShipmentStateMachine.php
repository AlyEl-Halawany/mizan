<?php

namespace App\Domain\Shipments;

use App\Enums\ActorType;
use App\Enums\ShipmentStatus;
use App\Events\ShipmentStatusChanged;
use App\Exceptions\InvalidTransition;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Support\Auditor;
use Illuminate\Support\Facades\DB;

class ShipmentStateMachine
{
    /** Maximum failed delivery attempts before a parcel goes back to the merchant. */
    public const MAX_ATTEMPTS = 3;

    /**
     * Every legal edge in the shipment lifecycle. Anything not listed here is
     * rejected, including moves out of a terminal state.
     *
     * @var array<string, array<int, ShipmentStatus>>
     */
    private const TRANSITIONS = [
        'created' => [ShipmentStatus::PickupScheduled, ShipmentStatus::Cancelled],
        'pickup_scheduled' => [ShipmentStatus::PickedUp, ShipmentStatus::Cancelled],
        'picked_up' => [ShipmentStatus::InTransit],
        'in_transit' => [ShipmentStatus::OutForDelivery],
        'out_for_delivery' => [ShipmentStatus::Delivered, ShipmentStatus::Failed],
        'failed' => [ShipmentStatus::OutForDelivery, ShipmentStatus::Returned],
        'delivered' => [],
        'returned' => [],
        'cancelled' => [],
    ];

    public function __construct(private readonly DeliveryPoster $deliveryPoster) {}

    public function canTransition(ShipmentStatus $from, ShipmentStatus $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from->value] ?? [], true);
    }

    /** @return array<int, ShipmentStatus> */
    public function allowedFrom(ShipmentStatus $from): array
    {
        return self::TRANSITIONS[$from->value] ?? [];
    }

    /**
     * Move a shipment to a new status, writing the timeline entry and the
     * audit record in the same transaction as the status change.
     *
     * @param  array<string, mixed>  $meta
     */
    public function transition(
        Shipment $shipment,
        ShipmentStatus $to,
        ActorType $actorType = ActorType::System,
        ?string $actorId = null,
        ?string $reason = null,
        array $meta = [],
    ): Shipment {
        $from = $shipment->status;

        if ($from === $to) {
            return $shipment;
        }

        if (! $this->canTransition($from, $to)) {
            throw InvalidTransition::between($from->value, $to->value);
        }

        $this->guard($shipment, $to);

        return DB::transaction(function () use ($shipment, $from, $to, $actorType, $actorId, $reason, $meta) {
            $attributes = ['status' => $to->value];

            match ($to) {
                ShipmentStatus::PickedUp => $attributes['picked_up_at'] = now(),
                ShipmentStatus::Delivered => $attributes['delivered_at'] = now(),
                ShipmentStatus::Cancelled => $attributes['cancelled_at'] = now(),
                ShipmentStatus::Failed => $attributes['delivery_attempts'] = $shipment->delivery_attempts + 1,
                default => null,
            };

            if ($to === ShipmentStatus::Failed && $reason !== null) {
                $attributes['last_failure_reason'] = $reason;
            }

            if ($to === ShipmentStatus::PickupScheduled && $shipment->price_locked_at === null) {
                $attributes['price_locked_at'] = now();
            }

            $shipment->fill($attributes)->save();

            $shipmentEvent = ShipmentEvent::create([
                'shipment_id' => $shipment->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'reason' => $reason,
                'actor_type' => $actorType->value,
                'actor_id' => $actorId,
                'meta' => $meta === [] ? null : $meta,
                'occurred_at' => now(),
                'created_at' => now(),
            ]);

            DB::afterCommit(fn () => event(new ShipmentStatusChanged($shipment, $shipmentEvent)));

            Auditor::record(
                action: 'shipment.status_changed',
                subject: $shipment,
                changes: ['from' => $from->value, 'to' => $to->value, 'reason' => $reason],
                merchantId: $shipment->merchant_id,
                actorType: $actorType,
                actorId: $actorId,
            );

            if ($to === ShipmentStatus::Delivered) {
                $this->deliveryPoster->post($shipment);
            }

            return $shipment->refresh();
        });
    }

    private function guard(Shipment $shipment, ShipmentStatus $to): void
    {
        if ($to === ShipmentStatus::Cancelled && $shipment->picked_up_at !== null) {
            throw new InvalidTransition('A parcel that has already been picked up cannot be cancelled.');
        }

        if ($to === ShipmentStatus::Delivered && $shipment->carrier_tracking_number === null) {
            throw new InvalidTransition('A parcel cannot be marked delivered before the carrier has booked it.');
        }

        if ($to === ShipmentStatus::Returned && $shipment->delivery_attempts < self::MAX_ATTEMPTS) {
            throw new InvalidTransition(
                'A parcel can only be returned after '.self::MAX_ATTEMPTS.' failed delivery attempts.'
            );
        }
    }
}
