<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Ledger\LedgerService;
use App\Http\Controllers\Controller;
use App\Models\DailyMetric;
use App\Models\Merchant;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function daily(Request $request): JsonResponse
    {
        /** @var Merchant $merchant */
        $merchant = $request->attributes->get('merchant');

        $days = (int) $request->integer('days', 14);
        $days = max(1, min(90, $days));

        $rows = DailyMetric::query()
            ->where('merchant_id', $merchant->id)
            ->orderByDesc('day')
            ->limit($days)
            ->get()
            ->map(fn (DailyMetric $metric) => [
                'day' => $metric->day->toDateString(),
                'shipments' => (int) $metric->shipments_count,
                'delivered' => (int) $metric->delivered_count,
                'failed' => (int) $metric->failed_count,
                'returned' => (int) $metric->returned_count,
                'cod_collected' => Money::toDecimal($metric->cod_collected_piastres),
                'fee_revenue' => Money::toDecimal($metric->fee_revenue_piastres),
            ]);

        return response()->json(['data' => $rows]);
    }

    public function accounts(LedgerService $ledger): JsonResponse
    {
        return response()->json([
            'data' => array_map(fn (array $row) => [
                'code' => $row['code'],
                'name' => $row['name'],
                'type' => $row['type'],
                'balance' => Money::toDecimal($row['balance_piastres']),
            ], $ledger->trialBalance()),
        ]);
    }
}
