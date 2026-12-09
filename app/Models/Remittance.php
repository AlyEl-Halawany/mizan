<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Remittance extends Model
{
    protected $fillable = [
        'merchant_id',
        'carrier_id',
        'imported_by',
        'reference',
        'statement_date',
        'file_name',
        'row_count',
        'total_collected_piastres',
        'total_fee_piastres',
        'total_net_piastres',
        'status',
    ];

    protected function casts(): array
    {
        return ['statement_date' => 'date'];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return BelongsTo<Carrier, $this> */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    /** @return BelongsTo<User, $this> */
    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    /** @return HasMany<RemittanceLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(RemittanceLine::class);
    }

    /** Lines that still need a human decision: exceptions that were not resolved. */
    public function exceptionCount(): int
    {
        return $this->lines()
            ->whereNotIn('match_status', ['pending', 'matched'])
            ->whereNull('resolved_at')
            ->count();
    }

    public function isFullyReconciled(): bool
    {
        return $this->exceptionCount() === 0
            && $this->lines()->where('match_status', 'pending')->count() === 0;
    }
}
