<?php

namespace App\Http\Controllers\Console;

use App\Domain\Ledger\LedgerService;
use App\Http\Controllers\Controller;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\Tariff;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function tariffs(Request $request): View
    {
        return view('settings.tariffs', [
            'tariffs' => Tariff::query()
                ->with('zone')
                ->where('merchant_id', $request->user()->merchant_id)
                ->orderBy('zone_id')
                ->orderBy('min_weight_g')
                ->get(),
        ]);
    }

    public function ledger(Request $request, LedgerService $ledger): View
    {
        return view('ledger.index', [
            'accounts' => $ledger->trialBalance(),
            'entries' => LedgerEntry::query()
                ->with('account')
                ->whereIn('account_id', LedgerAccount::query()
                    ->where('merchant_id', $request->user()->merchant_id)
                    ->orWhereNull('merchant_id')
                    ->select('id'))
                ->orderByDesc('id')
                ->limit(40)
                ->get(),
        ]);
    }
}
