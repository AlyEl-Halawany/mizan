<?php

namespace App\Events;

use App\Models\Shipment;
use App\Models\ShipmentEvent;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired after a shipment moves, so an open console updates the timeline
 * without polling. Broadcast immediately: the status change has already been
 * committed and is small.
 */
class ShipmentStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Shipment $shipment,
        public readonly ShipmentEvent $event,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('merchants.'.$this->shipment->merchant_id.'.shipments')];
    }

    public function broadcastAs(): string
    {
        return 'shipment.status';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'reference' => $this->shipment->reference,
            'from' => $this->event->from_status?->value,
            'to' => $this->event->to_status->value,
            'label' => $this->event->to_status->label(),
            'tone' => $this->event->to_status->tone(),
            'reason' => $this->event->reason,
            'actor' => $this->event->actor_type->value,
            'occurred_at' => $this->event->occurred_at?->toIso8601String(),
        ];
    }
}
