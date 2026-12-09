<?php

namespace App\Models;

use App\Enums\AccountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LedgerAccount extends Model
{
    protected $fillable = [
        'merchant_id',
        'code',
        'name',
        'type',
    ];

    protected function casts(): array
    {
        return ['type' => AccountType::class];
    }

    /** @return HasMany<LedgerEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'account_id');
    }

    /**
     * Balance in piastres. Debits are positive for assets and expenses,
     * credits are positive for liabilities and revenue.
     */
    public function balancePiastres(): int
    {
        $debits = (int) $this->entries()->where('direction', 'debit')->sum('amount_piastres');
        $credits = (int) $this->entries()->where('direction', 'credit')->sum('amount_piastres');

        return match ($this->type) {
            AccountType::Asset, AccountType::Expense => $debits - $credits,
            AccountType::Liability, AccountType::Revenue => $credits - $debits,
        };
    }
}
