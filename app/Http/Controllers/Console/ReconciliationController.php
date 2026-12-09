<?php

namespace App\Http\Controllers\Console;

use App\Domain\Reconciliation\ReconciliationMatcher;
use App\Domain\Reconciliation\RemittanceImporter;
use App\Enums\ActorType;
use App\Exceptions\RemittanceRejected;
use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Remittance;
use App\Models\RemittanceLine;
use App\Support\Auditor;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReconciliationController extends Controller
{
    public function index(Request $request): View
    {
        $remittances = Remittance::query()
            ->with('carrier')
            ->where('merchant_id', $request->user()->merchant_id)
            ->orderByDesc('statement_date')
            ->orderByDesc('id')
            ->paginate(15);

        return view('reconciliation.index', [
            'remittances' => $remittances,
            'carriers' => Carrier::query()->where('active', true)->orderBy('name')->get(),
            'totals' => [
                'open_exceptions' => RemittanceLine::query()
                    ->whereIn('remittance_id', Remittance::query()
                        ->where('merchant_id', $request->user()->merchant_id)
                        ->select('id'))
                    ->whereNotIn('match_status', ['pending', 'matched'])
                    ->whereNull('resolved_at')
                    ->count(),
                'imported' => $remittances->total(),
            ],
        ]);
    }

    public function store(Request $request, RemittanceImporter $importer, ReconciliationMatcher $matcher): RedirectResponse
    {
        $data = $request->validate([
            'carrier_code' => ['required', 'string', 'exists:carriers,code'],
            'reference' => ['required', 'string', 'max:48'],
            'statement_date' => ['required', 'date'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $carrier = Carrier::query()->where('code', $data['carrier_code'])->firstOrFail();

        try {
            [$remittance] = $importer->import(
                merchant: $request->user()->merchant,
                carrier: $carrier,
                reference: $data['reference'],
                statementDate: Carbon::parse($data['statement_date']),
                csv: (string) file_get_contents($request->file('file')->getRealPath()),
                fileName: $request->file('file')->getClientOriginalName(),
                importedBy: $request->user(),
            );
        } catch (RemittanceRejected $exception) {
            return back()
                ->withInput()
                ->withErrors(['file' => $exception->getMessage()])
                ->with('import_errors', $exception->errors);
        }

        $counts = $matcher->reconcile($remittance);

        return redirect()
            ->route('reconciliation.show', $remittance)
            ->with('status', sprintf(
                'Statement %s imported: %d matched, %d exceptions.',
                $remittance->reference,
                $counts['matched'] ?? 0,
                ($counts['short'] ?? 0) + ($counts['over'] ?? 0) + ($counts['duplicate'] ?? 0) + ($counts['unmatched'] ?? 0),
            ));
    }

    public function show(Request $request, Remittance $remittance): View
    {
        abort_unless($remittance->merchant_id === $request->user()->merchant_id, 404);

        return view('reconciliation.show', [
            'remittance' => $remittance->load(['carrier', 'lines.shipment', 'importer']),
            'summary' => $remittance->lines()
                ->select('match_status', DB::raw('count(*) as total'), DB::raw('sum(variance_piastres) as variance'))
                ->groupBy('match_status')
                ->get(),
        ]);
    }

    public function resolve(Request $request, Remittance $remittance, RemittanceLine $line, ReconciliationMatcher $matcher): RedirectResponse
    {
        abort_unless($remittance->merchant_id === $request->user()->merchant_id, 404);
        abort_unless($line->remittance_id === $remittance->id, 404);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:255'],
        ]);

        $matcher->resolve($line, $data['note'], $request->user()->id);

        Auditor::record(
            action: 'remittance.line_resolved',
            subject: $line,
            changes: ['note' => $data['note'], 'status' => $line->match_status->value],
            merchantId: $remittance->merchant_id,
            actorType: ActorType::User,
            actorId: (string) $request->user()->id,
        );

        return back()->with('status', 'Line marked as resolved.');
    }

    public function statement(Request $request, Remittance $remittance): Response
    {
        abort_unless($remittance->merchant_id === $request->user()->merchant_id, 404);

        $rows = [['shipment_reference', 'collected', 'fee', 'net', 'variance', 'match_status', 'resolved']];

        foreach ($remittance->lines()->orderBy('id')->get() as $line) {
            $rows[] = [
                $line->shipment_reference,
                Money::toDecimal($line->collected_piastres),
                Money::toDecimal($line->fee_piastres),
                Money::toDecimal($line->net_piastres),
                Money::toDecimal($line->variance_piastres),
                $line->match_status->value,
                $line->isResolved() ? 'yes' : 'no',
            ];
        }

        $csv = implode("\n", array_map(fn (array $row) => implode(',', $row), $rows))."\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="statement-'.$remittance->reference.'.csv"',
        ]);
    }
}
