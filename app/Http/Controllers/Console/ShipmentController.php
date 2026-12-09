<?php

namespace App\Http\Controllers\Console;

use App\Domain\Shipments\ShipmentStateMachine;
use App\Enums\ActorType;
use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Models\CarrierEvent;
use App\Models\Shipment;
use App\Support\Auditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Shipment::query()
            ->with(['carrier', 'zone'])
            ->where('merchant_id', $request->user()->merchant_id)
            ->orderByDesc('id');

        if ($request->filled('status') && in_array($request->input('status'), ShipmentStatus::values(), true)) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(fn ($builder) => $builder
                ->where('reference', 'like', $term)
                ->orWhere('recipient_name', 'like', $term)
                ->orWhere('recipient_phone', 'like', $term));
        }

        if ($request->filled('governorate')) {
            $query->where('governorate', (string) $request->input('governorate'));
        }

        return view('shipments.index', [
            'shipments' => $query->paginate(20)->withQueryString(),
            'statuses' => ShipmentStatus::cases(),
            'governorates' => Shipment::query()
                ->where('merchant_id', $request->user()->merchant_id)
                ->distinct()
                ->orderBy('governorate')
                ->pluck('governorate'),
        ]);
    }

    public function show(Request $request, string $reference): View
    {
        $shipment = $this->find($request, $reference);

        return view('shipments.show', [
            'shipment' => $shipment->load(['carrier', 'zone', 'tariff', 'events', 'driver']),
            'carrierEvents' => CarrierEvent::query()
                ->where('shipment_id', $shipment->id)
                ->orderByDesc('received_at')
                ->limit(10)
                ->get(),
            'allowed' => app(ShipmentStateMachine::class)->allowedFrom($shipment->status),
        ]);
    }

    public function cancel(Request $request, string $reference, ShipmentStateMachine $stateMachine): RedirectResponse
    {
        $shipment = $this->find($request, $reference);

        $stateMachine->transition(
            shipment: $shipment,
            to: ShipmentStatus::Cancelled,
            actorType: ActorType::User,
            actorId: (string) $request->user()->id,
            reason: 'cancelled_from_console',
        );

        return back()->with('status', "Shipment {$shipment->reference} cancelled.");
    }

    public function reschedule(Request $request, string $reference): RedirectResponse
    {
        $shipment = $this->find($request, $reference);

        $data = $request->validate([
            'scheduled_pickup_date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        if ($shipment->isTerminal()) {
            return back()->withErrors(['scheduled_pickup_date' => 'A closed shipment cannot be rescheduled.']);
        }

        $previous = $shipment->scheduled_pickup_date?->toDateString();
        $shipment->update(['scheduled_pickup_date' => $data['scheduled_pickup_date']]);

        Auditor::record(
            action: 'shipment.rescheduled',
            subject: $shipment,
            changes: ['from' => $previous, 'to' => $data['scheduled_pickup_date']],
            merchantId: $shipment->merchant_id,
            actorType: ActorType::User,
            actorId: (string) $request->user()->id,
        );

        return back()->with('status', 'Pickup rescheduled.');
    }

    private function find(Request $request, string $reference): Shipment
    {
        return Shipment::query()
            ->where('merchant_id', $request->user()->merchant_id)
            ->where('reference', $reference)
            ->firstOrFail();
    }
}
