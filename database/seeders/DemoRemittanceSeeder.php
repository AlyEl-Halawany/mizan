<?php

namespace Database\Seeders;

use App\Domain\Reconciliation\ReconciliationMatcher;
use App\Domain\Reconciliation\RemittanceImporter;
use App\Domain\Reporting\DailyMetricsRollup;
use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Merchant;
use App\Models\Shipment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoRemittanceSeeder extends Seeder
{
    public function run(): void
    {
        $importer = app(RemittanceImporter::class);
        $matcher = app(ReconciliationMatcher::class);

        $zahra = Merchant::query()->where('slug', 'zahra-home')->firstOrFail();
        $kayan = Merchant::query()->where('slug', 'kayan-sport')->firstOrFail();
        $nile = Carrier::query()->where('code', 'NILE')->firstOrFail();
        $delta = Carrier::query()->where('code', 'DELTA')->firstOrFail();

        [$zahraCsv, $zahraDate] = $this->statementFor($zahra, $nile, true);

        if ($zahraCsv !== null) {
            [$remittance] = $importer->import(
                merchant: $zahra,
                carrier: $nile,
                reference: 'NILE-2026-12-01',
                statementDate: Carbon::parse($zahraDate),
                csv: $zahraCsv,
                fileName: 'nile-express-2026-12-01.csv',
            );

            $matcher->reconcile($remittance);
        }

        [$kayanCsv, $kayanDate] = $this->statementFor($kayan, $delta, false);

        if ($kayanCsv !== null) {
            [$remittance] = $importer->import(
                merchant: $kayan,
                carrier: $delta,
                reference: 'DELTA-2026-12-02',
                statementDate: Carbon::parse($kayanDate),
                csv: $kayanCsv,
                fileName: 'delta-logistics-2026-12-02.csv',
            );

            $matcher->reconcile($remittance);
        }

        $rollup = app(DailyMetricsRollup::class);

        foreach (range(0, 21) as $daysAgo) {
            $rollup->forDate(Carbon::today()->subDays($daysAgo));
        }
    }

    /**
     * @return array{0: string|null, 1: string}
     */
    private function statementFor(Merchant $merchant, Carrier $carrier, bool $withExceptions): array
    {
        $shipments = Shipment::query()
            ->where('merchant_id', $merchant->id)
            ->where('carrier_id', $carrier->id)
            ->where('status', ShipmentStatus::Delivered->value)
            ->where('cod_amount_piastres', '>', 0)
            ->orderBy('id')
            ->limit(16)
            ->get();

        if ($shipments->count() < 3) {
            return [null, Carbon::today()->toDateString()];
        }

        $rows = ['shipment_reference,collected,fee,net'];

        foreach ($shipments as $index => $shipment) {
            $collected = $shipment->cod_amount_piastres;
            $fee = $shipment->total_fee_piastres;

            if ($withExceptions && $index === 2) {
                $collected -= 1500;
            }

            if ($withExceptions && $index === 4) {
                $collected += 800;
            }

            $rows[] = implode(',', [
                $shipment->reference,
                number_format($collected / 100, 2, '.', ''),
                number_format($fee / 100, 2, '.', ''),
                number_format(($collected - $fee) / 100, 2, '.', ''),
            ]);
        }

        if ($withExceptions) {
            $first = $shipments->first();
            $collected = $first->cod_amount_piastres;
            $fee = $first->total_fee_piastres;

            $rows[] = implode(',', [
                $first->reference,
                number_format($collected / 100, 2, '.', ''),
                number_format($fee / 100, 2, '.', ''),
                number_format(($collected - $fee) / 100, 2, '.', ''),
            ]);

            $rows[] = 'MZ-UNKNOWN-9,350.00,50.00,300.00';
        }

        return [implode("\n", $rows)."\n", Carbon::today()->subDay()->toDateString()];
    }
}
