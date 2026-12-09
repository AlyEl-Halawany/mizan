<?php

namespace Tests\Unit;

use App\Domain\Shipments\ShipmentStateMachine;
use App\Enums\ActorType;
use App\Enums\ShipmentStatus;
use App\Exceptions\InvalidTransition;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentStateMachineTest extends TestCase
{
    use RefreshDatabase;

    private ShipmentStateMachine $machine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->machine = app(ShipmentStateMachine::class);
    }

    public function test_it_walks_the_happy_path(): void
    {
        $shipment = Shipment::factory()->create(['cod_amount_piastres' => 0, 'total_fee_piastres' => 5000]);

        foreach ([
            ShipmentStatus::PickupScheduled,
            ShipmentStatus::PickedUp,
            ShipmentStatus::InTransit,
            ShipmentStatus::OutForDelivery,
            ShipmentStatus::Delivered,
        ] as $status) {
            $shipment = $this->machine->transition($shipment, $status, ActorType::System);
        }

        $this->assertSame(ShipmentStatus::Delivered, $shipment->status);
        $this->assertNotNull($shipment->delivered_at);
        $this->assertSame(5, ShipmentEvent::query()->where('shipment_id', $shipment->id)->count());
    }

    public function test_it_refuses_to_skip_steps(): void
    {
        $shipment = Shipment::factory()->create();

        $this->expectException(InvalidTransition::class);

        $this->machine->transition($shipment, ShipmentStatus::Delivered);
    }

    public function test_it_refuses_to_move_a_terminal_shipment(): void
    {
        $shipment = Shipment::factory()->create(['status' => ShipmentStatus::Cancelled->value]);

        $this->expectException(InvalidTransition::class);

        $this->machine->transition($shipment, ShipmentStatus::PickupScheduled);
    }

    public function test_a_parcel_cannot_be_cancelled_after_pickup(): void
    {
        $shipment = Shipment::factory()->create([
            'status' => ShipmentStatus::PickedUp->value,
            'picked_up_at' => now(),
        ]);

        $this->expectException(InvalidTransition::class);

        $this->machine->transition($shipment, ShipmentStatus::Cancelled);
    }

    public function test_a_parcel_cannot_be_delivered_without_a_carrier_booking(): void
    {
        $shipment = Shipment::factory()->create([
            'status' => ShipmentStatus::OutForDelivery->value,
            'carrier_tracking_number' => null,
        ]);

        $this->expectException(InvalidTransition::class);

        $this->machine->transition($shipment, ShipmentStatus::Delivered);
    }

    public function test_a_parcel_is_returned_only_after_three_failed_attempts(): void
    {
        $shipment = Shipment::factory()->create([
            'status' => ShipmentStatus::Failed->value,
            'delivery_attempts' => 2,
        ]);

        try {
            $this->machine->transition($shipment, ShipmentStatus::Returned);
            $this->fail('A return before three attempts should be refused.');
        } catch (InvalidTransition) {
            $this->assertSame(ShipmentStatus::Failed, $shipment->fresh()->status);
        }

        $shipment->update(['delivery_attempts' => 3]);

        $returned = $this->machine->transition($shipment->fresh(), ShipmentStatus::Returned);

        $this->assertSame(ShipmentStatus::Returned, $returned->status);
    }

    public function test_a_failed_attempt_is_counted_and_reasoned(): void
    {
        $shipment = Shipment::factory()->create(['status' => ShipmentStatus::OutForDelivery->value]);

        $shipment = $this->machine->transition(
            shipment: $shipment,
            to: ShipmentStatus::Failed,
            reason: 'recipient_unreachable',
        );

        $this->assertSame(1, $shipment->delivery_attempts);
        $this->assertSame('recipient_unreachable', $shipment->last_failure_reason);
    }

    public function test_transitioning_to_the_same_status_is_a_no_op(): void
    {
        $shipment = Shipment::factory()->create(['status' => ShipmentStatus::Created->value]);

        $result = $this->machine->transition($shipment, ShipmentStatus::Created);

        $this->assertSame(0, ShipmentEvent::query()->where('shipment_id', $shipment->id)->count());
        $this->assertSame($shipment->id, $result->id);
    }

    public function test_it_reports_the_edges_it_allows(): void
    {
        $allowed = array_map(
            fn (ShipmentStatus $status) => $status->value,
            $this->machine->allowedFrom(ShipmentStatus::OutForDelivery),
        );

        $this->assertSame(['delivered', 'failed'], $allowed);
        $this->assertTrue($this->machine->canTransition(ShipmentStatus::Created, ShipmentStatus::Cancelled));
        $this->assertFalse($this->machine->canTransition(ShipmentStatus::Delivered, ShipmentStatus::Returned));
    }
}
