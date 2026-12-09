<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dispute extends Model
{
    protected $fillable = [
        'remittance_line_id',
        'opened_by',
        'status',
        'note',
        'resolution_note',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    /** @return BelongsTo<RemittanceLine, $this> */
    public function line(): BelongsTo
    {
        return $this->belongsTo(RemittanceLine::class, 'remittance_line_id');
    }
}
