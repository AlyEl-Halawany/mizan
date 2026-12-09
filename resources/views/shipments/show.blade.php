@extends('layouts.app')

@section('title', $shipment->reference)

@section('content')
    <div class="page-head">
        <h1 class="mono" style="font-size:17px;">{{ $shipment->reference }}</h1>
        <span id="shipment-status">@include('partials.badge', ['label' => $shipment->status->label(), 'tone' => $shipment->status->tone()])</span>
        <span class="sub">{{ $shipment->carrier?->name ?? 'No carrier' }}@if ($shipment->carrier_tracking_number) &middot; {{ $shipment->carrier_tracking_number }}@endif</span>
        <div class="page-actions">
            <span class="row small muted" title="Live updates over the websocket"><span class="live-dot" id="live-dot"></span> live</span>
            @if ($shipment->status === \App\Enums\ShipmentStatus::Created || $shipment->status === \App\Enums\ShipmentStatus::PickupScheduled)
                <form method="POST" action="{{ route('shipments.cancel', $shipment->reference) }}" class="inline"
                      onsubmit="return confirm('Cancel {{ $shipment->reference }}?')">
                    @csrf
                    <button type="submit" class="btn small danger">Cancel shipment</button>
                </form>
            @endif
        </div>
    </div>

    <div class="split" style="margin-top:16px;">
        <div class="stack">
            <div class="card flush">
                <div class="card-head">
                    <h2>Status timeline</h2>
                    <span class="spacer"></span>
                    <span class="small muted">{{ $shipment->events->count() }} events</span>
                </div>
                <ul class="timeline" id="timeline">
                    @foreach ($shipment->events as $event)
                        <li>
                            <span class="when">{{ $event->occurred_at?->format('d M Y, H:i:s') }}</span>
                            <span>
                                @if ($event->from_status)
                                    <span class="muted">{{ $event->from_status->label() }}</span> &rarr;
                                @endif
                                <span class="strong">{{ $event->to_status->label() }}</span>
                                @if ($event->reason)
                                    <span class="muted small">&middot; {{ $event->reason }}</span>
                                @endif
                            </span>
                            <span class="small muted">{{ $event->actor_type->value }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="card flush">
                <div class="card-head"><h2>Carrier events</h2></div>
                <table>
                    <thead>
                        <tr><th>Received</th><th>Type</th><th>Status</th><th>Note</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($carrierEvents as $event)
                            <tr>
                                <td class="mono small">{{ $event->received_at?->format('d M, H:i:s') }}</td>
                                <td class="mono small">{{ $event->event_type }}</td>
                                <td>@include('partials.badge', ['label' => $event->status->label(), 'tone' => $event->status->tone()])</td>
                                <td class="small muted">{{ $event->error ?? 'applied' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="muted small">The carrier has not reported on this waybill yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="stack">
            <div class="card">
                <div class="eyebrow">Recipient</div>
                <dl class="dl" style="margin-top:12px;">
                    <dt>Name</dt><dd>{{ $shipment->recipient_name }}</dd>
                    <dt>Phone</dt><dd class="mono">{{ $shipment->recipient_phone }}</dd>
                    <dt>Address</dt><dd>{{ $shipment->address_line }}</dd>
                    <dt>Destination</dt><dd>{{ $shipment->city }}, {{ $shipment->governorate }}</dd>
                    <dt>Zone</dt><dd class="mono">{{ $shipment->zone?->code ?? '-' }}</dd>
                </dl>
            </div>

            <div class="card">
                <div class="eyebrow">Parcel and price</div>
                <dl class="dl" style="margin-top:12px;">
                    <dt>Weight</dt><dd class="mono">{{ number_format($shipment->weight_g) }} g</dd>
                    <dt>COD</dt><dd class="mono">{{ money($shipment->cod_amount_piastres) }}</dd>
                    <dt>Declared value</dt><dd class="mono">{{ money($shipment->declared_value_piastres) }}</dd>
                    <dt>Insured</dt><dd>{{ $shipment->insured ? 'Yes' : 'No' }}</dd>
                </dl>
                <table style="margin-top:12px;">
                    <tbody>
                        @foreach (($shipment->fee_breakdown ?? []) as $key => $value)
                            @if (str_ends_with($key, '_piastres') && $key !== 'total_piastres')
                                <tr>
                                    <td class="small muted" style="padding-left:0;">{{ ucfirst(str_replace('_', ' ', str_replace('_piastres', '', $key))) }}</td>
                                    <td class="num small" style="padding-right:0;">{{ money_plain((int) $value) }}</td>
                                </tr>
                            @endif
                        @endforeach
                        <tr>
                            <td class="strong" style="padding-left:0;">Total fee</td>
                            <td class="num strong" style="padding-right:0;">{{ money($shipment->total_fee_piastres) }}</td>
                        </tr>
                    </tbody>
                </table>
                <p class="small muted" style="margin:10px 0 0;">
                    Priced from {{ $shipment->tariff?->name ?? 'the account tariff' }} and frozen
                    @if ($shipment->price_locked_at) at {{ $shipment->price_locked_at->format('d M Y, H:i') }}@endif.
                </p>
            </div>

            <div class="card">
                <div class="eyebrow">Pickup</div>
                <form method="POST" action="{{ route('shipments.reschedule', $shipment->reference) }}" class="stack" style="margin-top:12px;">
                    @csrf
                    <div class="field">
                        <label for="scheduled_pickup_date">Scheduled pickup date</label>
                        <input id="scheduled_pickup_date" type="date" name="scheduled_pickup_date"
                               value="{{ $shipment->scheduled_pickup_date?->toDateString() ?? now()->toDateString() }}">
                    </div>
                    <button type="submit" class="btn small" @disabled($shipment->isTerminal())>Reschedule</button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
@endpush
