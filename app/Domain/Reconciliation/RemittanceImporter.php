<?php

namespace App\Domain\Reconciliation;

use App\Enums\ActorType;
use App\Exceptions\RemittanceRejected;
use App\Models\Carrier;
use App\Models\Merchant;
use App\Models\Remittance;
use App\Models\User;
use App\Support\Auditor;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Reads a carrier remittance file. A file with a single bad row is rejected
 * whole: a statement that half imported is worse than one that did not.
 */
class RemittanceImporter
{
    /** Accepted header aliases, lower cased. */
    private const HEADERS = [
        'reference' => ['shipment_reference', 'reference', 'waybill', 'awb'],
        'collected' => ['collected', 'cod', 'collected_amount'],
        'fee' => ['fee', 'shipping_fee', 'carrier_fee'],
        'net' => ['net', 'net_amount', 'remitted'],
    ];

    /**
     * @return array{0: Remittance, 1: array<int, array<string, mixed>>}
     */
    public function import(
        Merchant $merchant,
        Carrier $carrier,
        string $reference,
        Carbon $statementDate,
        string $csv,
        ?string $fileName = null,
        ?User $importedBy = null,
    ): array {
        [$rows, $errors] = $this->parse($csv);

        if ($errors !== []) {
            throw new RemittanceRejected('The remittance file was rejected.', $errors);
        }

        if ($rows === []) {
            throw new RemittanceRejected('The remittance file has no rows.', ['The file has a header but no data rows.']);
        }

        $remittance = DB::transaction(function () use ($merchant, $carrier, $reference, $statementDate, $fileName, $rows, $importedBy) {
            $remittance = Remittance::create([
                'merchant_id' => $merchant->id,
                'carrier_id' => $carrier->id,
                'imported_by' => $importedBy?->id,
                'reference' => $reference,
                'statement_date' => $statementDate->toDateString(),
                'file_name' => $fileName,
                'row_count' => count($rows),
                'total_collected_piastres' => array_sum(array_column($rows, 'collected_piastres')),
                'total_fee_piastres' => array_sum(array_column($rows, 'fee_piastres')),
                'total_net_piastres' => array_sum(array_column($rows, 'net_piastres')),
                'status' => 'imported',
            ]);

            foreach ($rows as $row) {
                $remittance->lines()->create([
                    'shipment_reference' => $row['reference'],
                    'collected_piastres' => $row['collected_piastres'],
                    'fee_piastres' => $row['fee_piastres'],
                    'net_piastres' => $row['net_piastres'],
                    'match_status' => 'pending',
                    'raw' => $row['raw'],
                ]);
            }

            Auditor::record(
                action: 'remittance.imported',
                subject: $remittance,
                changes: ['rows' => count($rows), 'net_piastres' => $remittance->total_net_piastres],
                merchantId: $merchant->id,
                actorType: $importedBy === null ? ActorType::System : ActorType::User,
                actorId: $importedBy?->id === null ? null : (string) $importedBy->id,
            );

            return $remittance;
        });

        return [$remittance, $rows];
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, string>}
     */
    public function parse(string $csv): array
    {
        $csv = ltrim($csv, "\u{FEFF}");
        $lines = preg_split('/\r\n|\n|\r/', trim($csv)) ?: [];

        if ($lines === []) {
            return [[], ['The file is empty.']];
        }

        $header = array_map(fn ($cell) => strtolower(trim((string) $cell)), str_getcsv(array_shift($lines)));
        $map = [];

        foreach (self::HEADERS as $field => $aliases) {
            foreach ($header as $index => $name) {
                if (in_array($name, $aliases, true)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        $missing = array_diff(array_keys(self::HEADERS), array_keys($map));

        if ($missing !== []) {
            return [[], ['The header is missing the column(s): '.implode(', ', $missing).'.']];
        }

        $rows = [];
        $errors = [];

        foreach ($lines as $offset => $line) {
            if (trim($line) === '') {
                continue;
            }

            $lineNumber = $offset + 2;
            $cells = str_getcsv($line);
            $reference = trim((string) ($cells[$map['reference']] ?? ''));

            if ($reference === '') {
                $errors[] = "Row {$lineNumber}: the shipment reference is empty.";

                continue;
            }

            try {
                $collected = Money::parse((string) ($cells[$map['collected']] ?? ''));
                $fee = Money::parse((string) ($cells[$map['fee']] ?? ''));
                $net = Money::parse((string) ($cells[$map['net']] ?? ''));
            } catch (\InvalidArgumentException $exception) {
                $errors[] = "Row {$lineNumber}: ".$exception->getMessage();

                continue;
            }

            if ($collected < 0 || $fee < 0 || $net < 0) {
                $errors[] = "Row {$lineNumber}: amounts cannot be negative.";

                continue;
            }

            if ($net !== $collected - $fee) {
                $errors[] = "Row {$lineNumber}: net {$net} does not equal collected {$collected} minus fee {$fee}.";

                continue;
            }

            $rows[] = [
                'reference' => $reference,
                'collected_piastres' => $collected,
                'fee_piastres' => $fee,
                'net_piastres' => $net,
                'raw' => ['line' => $lineNumber, 'cells' => $cells],
            ];
        }

        return [$rows, $errors];
    }
}
