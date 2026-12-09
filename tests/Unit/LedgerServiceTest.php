<?php

namespace Tests\Unit;

use App\Domain\Ledger\LedgerService;
use App\Domain\Shipments\DeliveryPoster;
use App\Enums\LedgerDirection;
use App\Models\LedgerEntry;
use App\Models\Merchant;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class LedgerServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unbalanced_journal_is_refused(): void
    {
        $ledger = app(LedgerService::class);

        $this->expectException(InvalidArgumentException::class);

        $ledger->post([
            ['account' => LedgerService::CASH, 'direction' => LedgerDirection::Debit, 'amount' => 1000],
            ['account' => LedgerService::FEE_REVENUE, 'direction' => LedgerDirection::Credit, 'amount' => 900],
        ]);

        $this->assertSame(0, LedgerEntry::query()->count());
    }

    public function test_a_balanced_journal_is_written_once_per_group(): void
    {
        $ledger = app(LedgerService::class);

        $entries = $ledger->post([
            ['account' => LedgerService::CASH, 'direction' => LedgerDirection::Debit, 'amount' => 2500],
            ['account' => LedgerService::FEE_REVENUE, 'direction' => LedgerDirection::Credit, 'amount' => 2500],
        ]);

        $this->assertCount(2, $entries);
        $this->assertSame($entries[0]->entry_group, $entries[1]->entry_group);
        $this->assertSame(1, LedgerEntry::query()->distinct()->count('entry_group'));
    }

    public function test_delivery_with_cod_splits_cash_between_the_merchant_and_the_fee(): void
    {
        $merchant = Merchant::factory()->create();
        $shipment = Shipment::factory()->create([
            'merchant_id' => $merchant->id,
            'cod_amount_piastres' => 25000,
            'total_fee_piastres' => 5000,
        ]);

        app(DeliveryPoster::class)->post($shipment);

        $ledger = app(LedgerService::class);

        $this->assertSame(25000, $ledger->account(LedgerService::CASH)->balancePiastres());
        $this->assertSame(20000, $ledger->account($ledger->merchantPayable($merchant))->balancePiastres());
        $this->assertSame(5000, $ledger->account(LedgerService::FEE_REVENUE)->balancePiastres());
    }

    public function test_delivery_without_cod_bills_the_fee_to_the_merchant(): void
    {
        $merchant = Merchant::factory()->create();
        $shipment = Shipment::factory()->create([
            'merchant_id' => $merchant->id,
            'cod_amount_piastres' => 0,
            'total_fee_piastres' => 4500,
        ]);

        app(DeliveryPoster::class)->post($shipment);

        $ledger = app(LedgerService::class);

        $this->assertSame(4500, $ledger->account($ledger->merchantReceivable($merchant))->balancePiastres());
        $this->assertSame(4500, $ledger->account(LedgerService::FEE_REVENUE)->balancePiastres());
        $this->assertSame(0, $ledger->account(LedgerService::CASH)->balancePiastres());
    }

    public function test_posting_a_delivery_twice_does_not_double_the_books(): void
    {
        $merchant = Merchant::factory()->create();
        $shipment = Shipment::factory()->create([
            'merchant_id' => $merchant->id,
            'cod_amount_piastres' => 10000,
            'total_fee_piastres' => 1000,
        ]);

        app(DeliveryPoster::class)->post($shipment);
        app(DeliveryPoster::class)->post($shipment);

        $this->assertSame(10000, app(LedgerService::class)->account(LedgerService::CASH)->balancePiastres());
        $this->assertSame(3, LedgerEntry::query()->count());
    }
}
