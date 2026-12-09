<?php

namespace App\Domain\Ledger;

use App\Enums\AccountType;
use App\Enums\LedgerDirection;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\Merchant;
use Illuminate\Support\Str;

class LedgerService
{
    public const CASH = 'platform:cod_cash';

    public const FEE_REVENUE = 'platform:fee_revenue';

    /**
     * Post a balanced set of entries. The sum of debits must equal the sum of
     * credits, otherwise nothing is written.
     *
     * @param  array<int, array{account: string, direction: LedgerDirection, amount: int, description?: string}>  $postings
     * @return array<int, LedgerEntry>
     */
    public function post(array $postings, ?int $merchantId = null, ?int $shipmentId = null, ?int $remittanceId = null): array
    {
        $debits = 0;
        $credits = 0;

        foreach ($postings as $posting) {
            $amount = $posting['amount'];

            if ($amount < 0) {
                throw new \InvalidArgumentException('Ledger postings cannot carry a negative amount.');
            }

            if ($posting['direction'] === LedgerDirection::Debit) {
                $debits += $amount;
            } else {
                $credits += $amount;
            }
        }

        if ($debits !== $credits) {
            throw new \InvalidArgumentException(
                "Unbalanced journal: debits {$debits} do not match credits {$credits}."
            );
        }

        if ($debits === 0) {
            return [];
        }

        $group = (string) Str::uuid();

        return array_map(fn (array $posting) => LedgerEntry::create([
            'account_id' => $this->account($posting['account'], $merchantId)->id,
            'shipment_id' => $shipmentId,
            'remittance_id' => $remittanceId,
            'entry_group' => $group,
            'direction' => $posting['direction']->value,
            'amount_piastres' => $posting['amount'],
            'currency' => 'EGP',
            'description' => $posting['description'] ?? $posting['account'],
            'occurred_at' => now(),
            'created_at' => now(),
        ]), $postings);
    }

    /** Find or create the account named by a ledger code. */
    public function account(string $code, ?int $merchantId = null): LedgerAccount
    {
        $type = match (true) {
            str_contains($code, 'cash'), str_contains($code, 'receivable') => AccountType::Asset,
            str_contains($code, 'payable') => AccountType::Liability,
            str_contains($code, 'revenue') => AccountType::Revenue,
            str_contains($code, 'expense') => AccountType::Expense,
            default => AccountType::Asset,
        };

        return LedgerAccount::firstOrCreate(
            ['code' => $code],
            [
                'merchant_id' => $merchantId,
                'name' => Str::of($code)->after(':')->replace('_', ' ')->replace(':', ' ')->title()->toString(),
                'type' => $type->value,
            ],
        );
    }

    public function merchantPayable(Merchant $merchant): string
    {
        return 'merchant:'.$merchant->id.':payable';
    }

    public function merchantReceivable(Merchant $merchant): string
    {
        return 'merchant:'.$merchant->id.':receivable';
    }

    /**
     * Net position of every account in piastres.
     *
     * @return array<int, array<string, mixed>>
     */
    public function trialBalance(): array
    {
        return LedgerAccount::query()
            ->orderBy('code')
            ->get()
            ->map(fn (LedgerAccount $account) => [
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type->value,
                'balance_piastres' => $account->balancePiastres(),
            ])
            ->all();
    }
}
