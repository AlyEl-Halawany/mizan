<?php

namespace Tests\Feature;

use App\Domain\Webhooks\WebhookSigner;
use App\Enums\CarrierEventStatus;
use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\CarrierEvent;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CarrierWebhookTest extends TestCase
{
    use RefreshDatabase;

    private Carrier $carrier;

    private Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->carrier = Carrier::factory()->create(['code' => 'NILE', 'webhook_secret' => 'carrier-secret']);
        $this->shipment = Shipment::factory()->create([
            'carrier_id' => $this->carrier->id,
            'status' => ShipmentStatus::InTransit->value,
            'carrier_tracking_number' => 'NILE-000111',
            'cod_amount_piastres' => 20000,
            'total_fee_piastres' => 3000,
        ]);
    }

    public function test_a_signed_event_moves_the_shipment(): void
    {
        $response = $this->postSigned([
            'event_id' => 'evt_1',
            'type' => 'out_for_delivery',
            'tracking_number' => 'NILE-000111',
        ]);

        $response->assertStatus(202)->assertJsonPath('data.status', 'applied');

        $this->assertSame(ShipmentStatus::OutForDelivery, $this->shipment->fresh()->status);
    }

    public function test_a_replayed_event_is_accepted_but_not_applied_twice(): void
    {
        $payload = ['event_id' => 'evt_2', 'type' => 'out_for_delivery', 'tracking_number' => 'NILE-000111'];

        $this->postSigned($payload)->assertStatus(202);
        $this->postSigned($payload)->assertStatus(200)->assertJsonPath('data.duplicate', true);

        $this->assertSame(1, CarrierEvent::query()->count());
        $this->assertSame(1, ShipmentEvent::query()->where('shipment_id', $this->shipment->id)->count());
    }

    public function test_an_unsigned_request_is_refused(): void
    {
        $this->postJson('/api/v1/webhooks/carriers/NILE', [
            'event_id' => 'evt_3',
            'type' => 'delivered',
        ])->assertStatus(401);

        $this->assertSame(0, CarrierEvent::query()->count());
    }

    public function test_a_stale_signature_is_refused(): void
    {
        $body = json_encode(['event_id' => 'evt_4', 'type' => 'delivered']);
        $timestamp = (string) now()->subHour()->timestamp;
        $signature = (new WebhookSigner)->sign($this->carrier, $timestamp, (string) $body);

        $this->call('POST', '/api/v1/webhooks/carriers/NILE', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X-MIZAN-TIMESTAMP' => $timestamp,
            'HTTP_X-MIZAN-SIGNATURE' => $signature,
        ], (string) $body)->assertStatus(401);
    }

    public function test_an_unknown_event_type_is_quarantined(): void
    {
        $this->postSigned([
            'event_id' => 'evt_5',
            'type' => 'lost_in_the_void',
            'tracking_number' => 'NILE-000111',
        ])->assertStatus(202)->assertJsonPath('data.status', 'quarantined');

        $event = CarrierEvent::query()->where('external_event_id', 'evt_5')->firstOrFail();
        $this->assertSame(CarrierEventStatus::Quarantined, $event->status);
        $this->assertNotNull($event->error);
    }

    public function test_an_event_for_an_unknown_shipment_is_quarantined(): void
    {
        $this->postSigned([
            'event_id' => 'evt_6',
            'type' => 'delivered',
            'tracking_number' => 'NOT-OURS',
        ])->assertStatus(202)->assertJsonPath('data.status', 'quarantined');
    }

    public function test_an_event_that_would_break_the_lifecycle_is_quarantined(): void
    {
        $this->postSigned([
            'event_id' => 'evt_7',
            'type' => 'delivered',
            'tracking_number' => 'NILE-000111',
        ])->assertStatus(202)->assertJsonPath('data.status', 'quarantined');

        $this->assertSame(ShipmentStatus::InTransit, $this->shipment->fresh()->status);
    }

    public function test_a_body_that_is_not_json_is_refused(): void
    {
        $body = 'not-json';
        $timestamp = (string) now()->timestamp;
        $signature = (new WebhookSigner)->sign($this->carrier, $timestamp, $body);

        $this->call('POST', '/api/v1/webhooks/carriers/NILE', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X-MIZAN-TIMESTAMP' => $timestamp,
            'HTTP_X-MIZAN-SIGNATURE' => $signature,
        ], $body)->assertStatus(422);
    }

    /** @param array<string, mixed> $payload */
    private function postSigned(array $payload): TestResponse
    {
        $body = (string) json_encode($payload);
        $timestamp = (string) now()->timestamp;
        $signature = (new WebhookSigner)->sign($this->carrier, $timestamp, $body);

        return $this->call('POST', '/api/v1/webhooks/carriers/NILE', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X-MIZAN-TIMESTAMP' => $timestamp,
            'HTTP_X-MIZAN-SIGNATURE' => $signature,
        ], $body);
    }
}
