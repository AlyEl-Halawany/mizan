<?php

namespace App\Domain\Reporting;

use App\Enums\ShipmentStatus;
use App\Models\DailyMetric;
use App\Models\Merchant;
use App\Models\Shipment;
use Illuminate\Support\Carbon;

class DailyMetricsRollup
{
    /**
     * Recompute one day of merchant metrics. Idempotent: running it twice for
     * the same day leaves the same numbers.
     */
    public function forDate(Carbon $date, ?Merchant $merchant = null): int
    {
        $start = $date->copy()->startOfDay();
        $end = $date->copy()->endOfDay();

        $merchants = $merchant !== null
            ? collect([$merchant])
            : Merchant::query()->orderBy('id')->get();

        foreach ($merchants as $current) {
            $base = Shipment::query()
                ->where('merchant_id', $current->id)
                ->whereBetween('created_at', [$start, $end]);

            $delivered = (clone $base)->where('status', ShipmentStatus::Delivered->value);

            DailyMetric::updateOrCreate(
                ['merchant_id' => $current->id, 'day' => $start->toDateString()],
                [
                    'shipments_count' => (clone $base)->count(),
                    'delivered_count' => (clone $delivered)->count(),
                    'failed_count' => (clone $base)->where('status', ShipmentStatus::Failed->value)->count(),
                    'returned_count' => (clone $base)->where('status', ShipmentStatus::Returned->value)->count(),
                    'cod_collected_piastres' => (int) (clone $delivered)->sum('cod_amount_piastres'),
                    'fee_revenue_piastres' => (int) (clone $delivered)->sum('total_fee_piastres'),
                    'computed_at' => now(),
                ],
            );
        }

        return $merchants->count();
    }
}
