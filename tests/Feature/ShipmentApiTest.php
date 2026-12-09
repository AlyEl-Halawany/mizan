<?php

namespace Tests\Feature;

use App\Enums\ApiScope;
use App\Enums\ShipmentStatus;
use App\Models\ApiKey;
use App\Models\Carrier;
use App\Models\Merchant;
use App\Models\Shipment;
use App\Models\Tariff;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentApiTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    private Carrier $carrier;

    private Zone $zone;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::factory()->create();
        $this->carrier = Carrier::factory()->create(['code' => 'NILE']);
        $this->zone = Zone::factory()->create(['code' => 'CAI-NASR', 'governorate' => 'Cairo']);

        Tariff::factory()->create([
            'merchant_id' => $this->merchant->id,
            'zone_id' => $this->zone->id,
            'base_fee_piastres' => 4500,
            'per_kg_piastres' => 1200,
            'cod_fee_bps' => 150,
        ]);

        [, $plain] = ApiKey::issue($this->merchant, 'Test key', ApiScope::values());
        $this->token = $plain;
    }

    public function test_a_request_without_a_key_is_refused(): void
    {
        $this->getJson('/api/v1/shipments')->assertStatus(401);
    }

    public function test_an_unknown_key_is_refused(): void
    {
        $this->withToken('mz_nope.secret')->getJson('/api/v1/shipments')->assertStatus(401);
    }

    public function test_a_revoked_key_is_refused(): void
    {
        $key = ApiKey::query()->firstOrFail();
        $key->update(['revoked_at' => now()]);

        $this->withToken($this->token)->getJson('/api/v1/shipments')->assertStatus(401);
    }

    public function test_a_key_without_the_scope_is_forbidden(): void
    {
        $this->merchant->apiKeys()->delete();
        [, $plain] = ApiKey::issue($this->merchant, 'Read only', [ApiScope::ShipmentsRead->value]);

        $this->withToken($plain)
            ->postJson('/api/v1/shipments', $this->payload())
            ->assertStatus(403);
    }

    public function test_a_quote_returns_the_breakdown(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/v1/quotes', [
                'zone_code' => 'CAI-NASR',
                'weight_g' => 2500,
                'cod_amount' => '250.00',
            ])
            ->assertOk()
            ->assertJsonPath('data.total', '84.75')
            ->assertJsonPath('data.cod_fee', '3.75');
    }

    public function test_it_creates_a_shipment_with_a_frozen_price(): void
    {
        $response = $this->withToken($this->token)
            ->postJson('/api/v1/shipments', $this->payload())
            ->assertStatus(201);

        $response->assertJsonPath('data.status', 'created');
        $response->assertJsonPath('data.pricing.total_fee', '84.75');

        $shipment = Shipment::query()->firstOrFail();

        $this->assertSame(8475, $shipment->total_fee_piastres);
        $this->assertSame($this->zone->id, $shipment->zone_id);
        $this->assertNotNull($shipment->price_locked_at);
        $this->assertSame(1, $shipment->events()->count());
    }

    public function test_a_later_tariff_change_does_not_repricing_an_existing_shipment(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/shipments', $this->payload())->assertStatus(201);

        Tariff::query()->update(['base_fee_piastres' => 9999]);

        $shipment = Shipment::query()->firstOrFail();

        $this->assertSame(8475, $shipment->total_fee_piastres);
    }

    public function test_a_shipment_without_a_tariff_is_refused(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/v1/shipments', $this->payload(['zone_code' => 'CAI-NASR', 'weight_g' => 99000]))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'rule_violation');
    }

    public function test_it_validates_the_payload(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/v1/shipments', $this->payload(['recipient_phone' => '12345']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['recipient_phone']);
    }

    public function test_it_lists_only_its_own_shipments(): void
    {
        Shipment::factory()->create(['merchant_id' => $this->merchant->id, 'reference' => 'MINE-1']);
        Shipment::factory()->create(['reference' => 'THEIRS-1']);

        $response = $this->withToken($this->token)->getJson('/api/v1/shipments')->assertOk();

        $references = array_column($response->json('data'), 'reference');

        $this->assertContains('MINE-1', $references);
        $this->assertNotContains('THEIRS-1', $references);
    }

    public function test_another_merchants_shipment_is_not_found(): void
    {
        Shipment::factory()->create(['reference' => 'THEIRS-2']);

        $this->withToken($this->token)->getJson('/api/v1/shipments/THEIRS-2')->assertStatus(404);
    }

    public function test_a_shipment_can_be_cancelled_once(): void
    {
        $shipment = Shipment::factory()->create([
            'merchant_id' => $this->merchant->id,
            'status' => ShipmentStatus::Created->value,
        ]);

        $this->withToken($this->token)
            ->postJson("/api/v1/shipments/{$shipment->reference}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->withToken($this->token)
            ->postJson("/api/v1/shipments/{$shipment->reference}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(1, $shipment->events()->where('to_status', 'cancelled')->count());
    }

    public function test_a_delivered_shipment_cannot_be_cancelled(): void
    {
        $shipment = Shipment::factory()->create([
            'merchant_id' => $this->merchant->id,
            'status' => ShipmentStatus::Delivered->value,
        ]);

        $this->withToken($this->token)
            ->postJson("/api/v1/shipments/{$shipment->reference}/cancel")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'invalid_transition');
    }

    public function test_it_reschedules_an_open_shipment(): void
    {
        $shipment = Shipment::factory()->create([
            'merchant_id' => $this->merchant->id,
            'status' => ShipmentStatus::PickupScheduled->value,
        ]);

        $this->withToken($this->token)
            ->postJson("/api/v1/shipments/{$shipment->reference}/reschedule", [
                'scheduled_pickup_date' => now()->addDays(2)->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('data.scheduled_pickup_date', now()->addDays(2)->toDateString());
    }

    /** @param array<string, mixed> $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'recipient_name' => 'Mona Abdelrahman',
            'recipient_phone' => '01012345678',
            'address_line' => '14 El Nasr Street, Apt 7',
            'city' => 'Cairo',
            'governorate' => 'Cairo',
            'zone_code' => 'CAI-NASR',
            'carrier_code' => 'NILE',
            'weight_g' => 2500,
            'cod_amount' => '250.00',
        ], $overrides);
    }
}
