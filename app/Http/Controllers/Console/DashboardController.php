<?php

namespace App\Http\Controllers\Console;

use App\Domain\Ledger\LedgerService;
use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Models\CarrierEvent;
use App\Models\DailyMetric;
use App\Models\Remittance;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, LedgerService $ledger): View
    {
        $merchant = $request->user()->merchant;
        $merchantId = $request->user()->merchant_id;

        $today = Shipment::query()->where('merchant_id', $merchantId)->whereDate('created_at', today());
        $open = Shipment::query()
            ->where('merchant_id', $merchantId)
            ->whereNotIn('status', [
                ShipmentStatus::Delivered->value,
                ShipmentStatus::Returned->value,
                ShipmentStatus::Cancelled->value,
            ]);

        $metrics = DailyMetric::query()
            ->where('merchant_id', $merchantId)
            ->orderByDesc('day')
            ->limit(14)
            ->get();

        return view('dashboard', [
            'merchant' => $merchant,
            'cards' => [
                'created_today' => (clone $today)->count(),
                'open' => (clone $open)->count(),
                'delivered_today' => Shipment::query()
                    ->where('merchant_id', $merchantId)
                    ->whereDate('delivered_at', today())
                    ->count(),
                'cod_in_custody' => (int) Shipment::query()
                    ->where('merchant_id', $merchantId)
                    ->where('status', ShipmentStatus::Delivered->value)
                    ->sum('cod_amount_piastres') - (int) Remittance::query()
                    ->where('merchant_id', $merchantId)
                    ->sum('total_net_piastres'),
            ],
            'metrics' => $metrics,
            'recent' => Shipment::query()
                ->with('carrier')
                ->where('merchant_id', $merchantId)
                ->orderByDesc('id')
                ->limit(8)
                ->get(),
            'exceptions' => Remittance::query()
                ->where('merchant_id', $merchantId)
                ->where('status', 'exceptions')
                ->count(),
            'quarantined' => CarrierEvent::query()
                ->where('status', 'quarantined')
                ->count(),
            'payable' => $merchant ? $ledger->account($ledger->merchantPayable($merchant))->balancePiastres() : 0,
        ]);
    }
}
