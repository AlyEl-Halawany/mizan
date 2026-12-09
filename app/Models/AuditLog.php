<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'merchant_id',
        'actor_type',
        'actor_id',
        'action',
        'subject_type',
        'subject_id',
        'changes',
        'request_id',
        'ip',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
