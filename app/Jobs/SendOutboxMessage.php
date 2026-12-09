<?php

namespace App\Jobs;

use App\Domain\Carriers\CarrierGateway;
use App\Domain\Shipments\ShipmentStateMachine;
use App\Enums\ActorType;
use App\Enums\ShipmentStatus;
use App\Models\OutboxMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Drains one row of the outbox. Carrier calls sit behind the gateway so the
 * outbox can be replayed against a different carrier client without touching
 * the domain.
 */
class SendOutboxMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $messageId) {}

    public function handle(CarrierGateway $gateway, ShipmentStateMachine $stateMachine): void
    {
        $message = OutboxMessage::query()->find($this->messageId);

        if (! $message instanceof OutboxMessage || $message->processed_at !== null) {
            return;
        }

        $shipment = $message->shipment;

        if ($shipment === null) {
            $message->update(['processed_at' => now(), 'last_error' => 'Shipment no longer exists.']);

            return;
        }

        try {
            $booking = $gateway->book($shipment);

            $shipment->update(['carrier_tracking_number' => $booking->trackingNumber]);

            if ($shipment->status === ShipmentStatus::Created) {
                $stateMachine->transition(
                    shipment: $shipment,
                    to: ShipmentStatus::PickupScheduled,
                    actorType: ActorType::System,
                    actorId: 'outbox',
                );
            }

            $message->update(['processed_at' => now(), 'last_error' => null]);
        } catch (Throwable $exception) {
            $this->reschedule($message, $exception->getMessage());
        }
    }

    private function reschedule(OutboxMessage $message, string $error): void
    {
        $attempts = $message->attempts + 1;
        $backoffSeconds = min(3600, 30 * (2 ** $attempts));

        $message->update([
            'attempts' => $attempts,
            'available_at' => now()->addSeconds($backoffSeconds),
            'last_error' => mb_substr($error, 0, 500),
        ]);
    }
}
