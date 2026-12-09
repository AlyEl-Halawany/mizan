<?php

namespace Tests\Feature;

use App\Domain\Reconciliation\ReconciliationMatcher;
use App\Domain\Reconciliation\RemittanceImporter;
use App\Enums\MatchStatus;
use App\Enums\ShipmentStatus;
use App\Exceptions\RemittanceRejected;
use App\Models\Carrier;
use App\Models\LedgerEntry;
use App\Models\Merchant;
use App\Models\Remittance;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RemittanceReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    private Carrier $carrier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::factory()->create();
        $this->carrier = Carrier::factory()->create(['code' => 'NILE']);

        $this->delivered('REF-MATCH', 10000, 1500);
        $this->delivered('REF-SHORT', 20000, 2000);
        $this->delivered('REF-OVER', 5000, 500);
        Shipment::factory()->create([
            'merchant_id' => $this->merchant->id,
            'reference' => 'REF-TRANSIT',
            'status' => ShipmentStatus::InTransit->value,
            'cod_amount_piastres' => 7000,
            'total_fee_piastres' => 700,
        ]);
    }

    public function test_it_imports_a_statement_and_classifies_every_line(): void
    {
        $remittance = $this->import($this->csv([
            ['REF-MATCH', '100.00', '15.00', '85.00'],
            ['REF-SHORT', '170.00', '20.00', '150.00'],
            ['REF-OVER', '55.00', '5.00', '50.00'],
            ['REF-MATCH', '100.00', '15.00', '85.00'],
            ['REF-MISSING', '300.00', '30.00', '270.00'],
            ['REF-TRANSIT', '70.00', '7.00', '63.00'],
        ]));

        $counts = app(ReconciliationMatcher::class)->reconcile($remittance);

        $this->assertSame(1, $counts['matched']);
        $this->assertSame(1, $counts['short']);
        $this->assertSame(1, $counts['over']);
        $this->assertSame(1, $counts['duplicate']);
        $this->assertSame(2, $counts['unmatched']);

        $remittance->refresh();
        $this->assertSame('exceptions', $remittance->status);
        $this->assertSame(6, $remittance->row_count);
        $this->assertSame(79500, $remittance->total_collected_piastres);
    }

    public function test_only_matched_lines_touch_the_ledger(): void
    {
        $remittance = $this->import($this->csv([
            ['REF-MATCH', '100.00', '15.00', '85.00'],
            ['REF-MISSING', '300.00', '30.00', '270.00'],
        ]));

        app(ReconciliationMatcher::class)->reconcile($remittance);

        $entries = LedgerEntry::query()->where('remittance_id', $remittance->id)->get();

        $this->assertCount(2, $entries);
        $this->assertSame(8500, (int) $entries->where('direction', 'debit')->sum('amount_piastres'));
        $this->assertSame(8500, (int) $entries->where('direction', 'credit')->sum('amount_piastres'));
    }

    public function test_reconciling_twice_does_not_post_twice(): void
    {
        $remittance = $this->import($this->csv([
            ['REF-MATCH', '100.00', '15.00', '85.00'],
        ]));

        $matcher = app(ReconciliationMatcher::class);
        $matcher->reconcile($remittance);
        $before = LedgerEntry::query()->count();

        $matcher->reconcile($remittance->fresh());

        $this->assertSame($before, LedgerEntry::query()->count());
        $this->assertSame(MatchStatus::Matched, $remittance->fresh()->lines()->first()->match_status);
    }

    public function test_a_statement_with_a_bad_row_is_rejected_whole(): void
    {
        $this->expectException(RemittanceRejected::class);

        $this->import($this->csv([
            ['REF-MATCH', '100.00', '15.00', '85.00'],
            ['REF-SHORT', '200.00', '20.00', '999.00'],
        ]));

        $this->assertSame(0, Remittance::query()->count());
    }

    public function test_a_statement_without_the_expected_columns_is_rejected(): void
    {
        $this->expectException(RemittanceRejected::class);

        app(RemittanceImporter::class)->import(
            merchant: $this->merchant,
            carrier: $this->carrier,
            reference: 'ST-1',
            statementDate: Carbon::now(),
            csv: "awb,total\nREF-MATCH,85.00\n",
        );
    }

    public function test_a_resolved_exception_stops_blocking_the_statement(): void
    {
        $remittance = $this->import($this->csv([
            ['REF-MATCH', '100.00', '15.00', '85.00'],
            ['REF-MISSING', '300.00', '30.00', '270.00'],
        ]));

        $matcher = app(ReconciliationMatcher::class);
        $matcher->reconcile($remittance);

        $line = $remittance->lines()->where('match_status', 'unmatched')->firstOrFail();
        $matcher->resolve($line, 'Carrier confirmed this waybill belongs to another account.');

        $this->assertSame('reconciled', $remittance->fresh()->status);
    }

    private function delivered(string $reference, int $cod, int $fee): Shipment
    {
        return Shipment::factory()->create([
            'merchant_id' => $this->merchant->id,
            'carrier_id' => $this->carrier->id,
            'reference' => $reference,
            'status' => ShipmentStatus::Delivered->value,
            'cod_amount_piastres' => $cod,
            'total_fee_piastres' => $fee,
            'delivered_at' => now(),
        ]);
    }

    /** @param array<int, array<int, string>> $rows */
    private function csv(array $rows): string
    {
        $lines = ['shipment_reference,collected,fee,net'];

        foreach ($rows as $row) {
            $lines[] = implode(',', $row);
        }

        return implode("\n", $lines)."\n";
    }

    private function import(string $csv): Remittance
    {
        [$remittance] = app(RemittanceImporter::class)->import(
            merchant: $this->merchant,
            carrier: $this->carrier,
            reference: 'ST-'.fake()->unique()->numerify('####'),
            statementDate: Carbon::now(),
            csv: $csv,
        );

        return $remittance;
    }
}
