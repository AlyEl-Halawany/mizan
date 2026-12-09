<?php

namespace Tests\Unit;

use App\Domain\Pricing\PricingService;
use App\Exceptions\TariffNotConfigured;
use App\Models\Merchant;
use App\Models\Tariff;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pricing = app(PricingService::class);
    }

    public function test_it_adds_base_weight_cod_and_insurance_fees(): void
    {
        $merchant = Merchant::factory()->create();
        $zone = Zone::factory()->create(['code' => 'CAI-NASR']);
        Tariff::factory()->create([
            'merchant_id' => $merchant->id,
            'zone_id' => $zone->id,
            'base_fee_piastres' => 4500,
            'per_kg_piastres' => 1200,
            'cod_fee_bps' => 150,
            'insurance_fee_bps' => 100,
        ]);

        $quote = $this->pricing->quote($merchant, $zone, 2500, 25000, 40000, true);

        $this->assertSame(4500, $quote->baseFeePiastres);
        $this->assertSame(3600, $quote->weightFeePiastres);
        $this->assertSame(375, $quote->codFeePiastres);
        $this->assertSame(400, $quote->insuranceFeePiastres);
        $this->assertSame(8875, $quote->totalPiastres);
        $this->assertSame(3, $quote->billableKg);
    }

    public function test_light_parcels_are_billed_as_one_kilogram(): void
    {
        $merchant = Merchant::factory()->create();
        $zone = Zone::factory()->create();
        Tariff::factory()->create([
            'merchant_id' => $merchant->id,
            'zone_id' => $zone->id,
            'per_kg_piastres' => 1200,
        ]);

        $quote = $this->pricing->quote($merchant, $zone, 300, 0);

        $this->assertSame(1, $quote->billableKg);
        $this->assertSame(1200, $quote->weightFeePiastres);
        $this->assertSame(0, $quote->codFeePiastres);
        $this->assertSame(0, $quote->insuranceFeePiastres);
    }

    public function test_insurance_is_ignored_unless_requested(): void
    {
        $merchant = Merchant::factory()->create();
        $zone = Zone::factory()->create();
        Tariff::factory()->create([
            'merchant_id' => $merchant->id,
            'zone_id' => $zone->id,
            'insurance_fee_bps' => 500,
        ]);

        $quote = $this->pricing->quote($merchant, $zone, 1000, 10000, 50000, false);

        $this->assertSame(0, $quote->insuranceFeePiastres);
    }

    public function test_a_zone_tariff_beats_a_merchant_wide_tariff(): void
    {
        $merchant = Merchant::factory()->create();
        $zone = Zone::factory()->create();
        Tariff::factory()->create([
            'merchant_id' => $merchant->id,
            'zone_id' => null,
            'name' => 'Merchant wide',
            'base_fee_piastres' => 5000,
        ]);
        Tariff::factory()->create([
            'merchant_id' => $merchant->id,
            'zone_id' => $zone->id,
            'name' => 'Zone specific',
            'base_fee_piastres' => 3500,
        ]);

        $quote = $this->pricing->quote($merchant, $zone, 1000, 0);

        $this->assertSame('Zone specific', $quote->tariff->name);
        $this->assertSame(3500, $quote->baseFeePiastres);
    }

    public function test_the_tightest_weight_slab_wins(): void
    {
        $merchant = Merchant::factory()->create();
        $zone = Zone::factory()->create();
        Tariff::factory()->create([
            'merchant_id' => $merchant->id,
            'zone_id' => $zone->id,
            'name' => 'Heavy',
            'min_weight_g' => 5000,
            'max_weight_g' => null,
            'base_fee_piastres' => 9000,
        ]);
        Tariff::factory()->create([
            'merchant_id' => $merchant->id,
            'zone_id' => $zone->id,
            'name' => 'Light',
            'min_weight_g' => 0,
            'max_weight_g' => 5000,
            'base_fee_piastres' => 4500,
        ]);

        $this->assertSame('Light', $this->pricing->quote($merchant, $zone, 3000, 0)->tariff->name);
        $this->assertSame('Heavy', $this->pricing->quote($merchant, $zone, 7000, 0)->tariff->name);
    }

    public function test_inactive_tariffs_are_skipped(): void
    {
        $merchant = Merchant::factory()->create();
        $zone = Zone::factory()->create();
        Tariff::factory()->create([
            'merchant_id' => $merchant->id,
            'zone_id' => $zone->id,
            'active' => false,
        ]);

        $this->expectException(TariffNotConfigured::class);

        $this->pricing->quote($merchant, $zone, 1000, 0);
    }

    public function test_a_merchant_cannot_borrow_another_merchants_tariff(): void
    {
        $merchant = Merchant::factory()->create();
        $other = Merchant::factory()->create();
        $zone = Zone::factory()->create();
        Tariff::factory()->create(['merchant_id' => $other->id, 'zone_id' => $zone->id]);

        $this->expectException(TariffNotConfigured::class);

        $this->pricing->quote($merchant, $zone, 1000, 0);
    }
}
