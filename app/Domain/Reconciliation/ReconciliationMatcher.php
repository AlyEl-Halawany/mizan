<?php

namespace App\Domain\Reconciliation;

use App\Domain\Ledger\LedgerService;
use App\Enums\LedgerDirection;
use App\Enums\MatchStatus;
use App\Enums\ShipmentStatus;
use App\Events\ReconciliationLineMatched;
use App\Models\LedgerEntry;
use App\Models\Remittance;
use App\Models\RemittanceLine;
use App\Models\Shipment;
use Illuminate\Support\Facades\DB;

/**
 * Matches each line of a remittance against the shipment it claims to pay for
 * and classifies whatever does not line up.
 */
class ReconciliationMatcher
{
    public function __construct(private readonly LedgerService $ledger) {}

    /**
     * @return array<string, int>
     */
    public function reconcile(Remittance $remittance): array
    {
        $counts = [];

        DB::transaction(function () use ($remittance, &$counts) {
            $remittance->load('lines');
            $seenShipments = [];

            foreach ($remittance->lines as $line) {
                if ($line->isResolved()) {
                    $counts[$line->match_status->value] = ($counts[$line->match_status->value] ?? 0) + 1;

                    continue;
                }

                $status = $this->classify($line, $remittance, $seenShipments);

                $line->match_status = $status->value;
                $line->save();

                DB::afterCommit(fn () => event(new ReconciliationLineMatched($line)));

                if ($status === MatchStatus::Matched) {
                    $this->postSettlement($line, $remittance);
                }

                $counts[$status->value] = ($counts[$status->value] ?? 0) + 1;
            }

            $remittance->status = $remittance->exceptionCount() === 0 ? 'reconciled' : 'exceptions';
            $remittance->save();
        });

        return $counts;
    }

    /**
     * @param  array<int, int>  $seenShipments
     */
    private function classify(RemittanceLine $line, Remittance $remittance, array &$seenShipments): MatchStatus
    {
        $shipment = Shipment::query()
            ->where('merchant_id', $remittance->merchant_id)
            ->where('reference', $line->shipment_reference)
            ->first();

        if (! $shipment instanceof Shipment) {
            $line->variance_piastres = $line->net_piastres;
            $line->resolution_note = 'No shipment with this reference on the account.';

            return MatchStatus::Unmatched;
        }

        $line->shipment_id = $shipment->id;

        if (isset($seenShipments[$shipment->id])) {
            $line->variance_piastres = $line->net_piastres;

            return MatchStatus::Duplicate;
        }

        $seenShipments[$shipment->id] = $line->id;

        if ($shipment->status !== ShipmentStatus::Delivered) {
            $line->variance_piastres = $line->net_piastres;
            $line->resolution_note = 'Shipment is not delivered yet.';

            return MatchStatus::Unmatched;
        }

        $expected = $shipment->expectedNetToMerchant();
        $variance = $line->net_piastres - $expected;
        $line->variance_piastres = $variance;

        return match (true) {
            $variance === 0 => MatchStatus::Matched,
            $variance < 0 => MatchStatus::Short,
            default => MatchStatus::Over,
        };
    }

    private function postSettlement(RemittanceLine $line, Remittance $remittance): void
    {
        $alreadyPosted = LedgerEntry::query()
            ->where('remittance_id', $remittance->id)
            ->where('shipment_id', $line->shipment_id)
            ->exists();

        if ($alreadyPosted) {
            return;
        }

        $merchant = $remittance->merchant;

        $this->ledger->post(
            postings: [
                [
                    'account' => $this->ledger->merchantPayable($merchant),
                    'direction' => LedgerDirection::Debit,
                    'amount' => $line->net_piastres,
                    'description' => "Remitted for {$line->shipment_reference}",
                ],
                [
                    'account' => LedgerService::CASH,
                    'direction' => LedgerDirection::Credit,
                    'amount' => $line->net_piastres,
                    'description' => "Cash released for {$line->shipment_reference}",
                ],
            ],
            merchantId: $merchant->id,
            shipmentId: $line->shipment_id,
            remittanceId: $remittance->id,
        );
    }

    /** Close an exception line after a human accepted the explanation. */
    public function resolve(RemittanceLine $line, string $note, ?int $userId = null): RemittanceLine
    {
        $line->forceFill([
            'resolved_at' => now(),
            'resolution_note' => $note,
        ])->save();

        $line->disputes()->where('status', 'open')->update([
            'status' => 'accepted',
            'resolution_note' => $note,
            'resolved_at' => now(),
        ]);

        $remittance = $line->remittance;
        $remittance->status = $remittance->exceptionCount() === 0 ? 'reconciled' : 'exceptions';
        $remittance->save();

        return $line->refresh();
    }
}
