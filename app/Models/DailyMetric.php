<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyMetric extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'merchant_id',
        'day',
        'shipments_count',
        'delivered_count',
        'failed_count',
        'returned_count',
        'cod_collected_piastres',
        'fee_revenue_piastres',
        'computed_at',
    ];

    protected function casts(): array
    {
        return [
            'day' => 'date',
            'computed_at' => 'datetime',
        ];
    }
}
