@extends('layouts.app')

@section('title', 'Overview')

@section('content')
    <div class="page-head">
        <h1>Overview</h1>
        <span class="sub">{{ $merchant?->name }} &middot; {{ $merchant?->currency }}</span>
    </div>
    <p class="muted small" style="margin:0 0 20px;">Everything below is this merchant's own book of record.</p>

    <div class="grid cols-4" style="margin-bottom:16px;">
        <div class="card kpi">
            <div class="eyebrow">Created today</div>
            <div class="value">{{ $cards['created_today'] }}</div>
            <div class="note">waybills booked since midnight</div>
        </div>
        <div class="card kpi">
            <div class="eyebrow">Open in flight</div>
            <div class="value">{{ $cards['open'] }}</div>
            <div class="note">not yet delivered, returned or cancelled</div>
        </div>
        <div class="card kpi">
            <div class="eyebrow">Delivered today</div>
            <div class="value">{{ $cards['delivered_today'] }}</div>
            <div class="note">cash collected at the door</div>
        </div>
        <div class="card kpi">
            <div class="eyebrow">COD in custody</div>
            <div class="value">{{ money($cards['cod_in_custody']) }}</div>
            <div class="note">collected and not yet remitted</div>
        </div>
    </div>

    <div class="split" style="margin-bottom:16px;">
        <div class="card flush">
            <div class="card-head">
                <h2>Recent shipments</h2>
                <span class="spacer"></span>
                <a class="small" href="{{ route('shipments.index') }}">All shipments</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Recipient</th>
                        <th>Carrier</th>
                        <th>Status</th>
                        <th class="num">COD (EGP)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recent as $shipment)
                        <tr>
                            <td class="mono"><a href="{{ route('shipments.show', $shipment->reference) }}">{{ $shipment->reference }}</a></td>
                            <td>{{ $shipment->recipient_name }}<div class="muted small">{{ $shipment->governorate }}</div></td>
                            <td class="mono small">{{ $shipment->carrier?->code ?? '-' }}</td>
                            <td>@include('partials.badge', ['label' => $shipment->status->label(), 'tone' => $shipment->status->tone()])</td>
                            <td class="num">{{ money_plain($shipment->cod_amount_piastres) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">No shipments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="stack">
            <div class="card">
                <div class="eyebrow">Needs a person</div>
                <dl class="dl" style="margin-top:12px;">
                    <dt>Open exceptions</dt>
                    <dd>{{ $exceptions === 0 ? 'None' : $exceptions.' statement'.($exceptions === 1 ? '' : 's').' with unresolved lines' }}</dd>
                    <dt>Quarantined events</dt>
                    <dd>{{ $quarantined === 0 ? 'None' : $quarantined.' carrier webhook'.($quarantined === 1 ? '' : 's').' not applied' }}</dd>
                    <dt>Owed to merchant</dt>
                    <dd class="mono">{{ money($payable) }}</dd>
                </dl>
                <div class="row" style="margin-top:14px;">
                    <a class="btn small" href="{{ route('reconciliation.index') }}">Open reconciliation</a>
                </div>
            </div>

            <div class="card">
                <div class="eyebrow">Last 14 days</div>
                <table style="margin-top:8px;">
                    <thead>
                        <tr><th>Day</th><th class="num">Shipments</th><th class="num">Delivered</th><th class="num">COD (EGP)</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($metrics as $metric)
                            <tr>
                                <td class="mono small">{{ $metric->day->format('d M') }}</td>
                                <td class="num small">{{ $metric->shipments_count }}</td>
                                <td class="num small">{{ $metric->delivered_count }}</td>
                                <td class="num small">{{ money_plain($metric->cod_collected_piastres) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="muted small">Run <span class="mono">php artisan metrics:rollup</span> to fill this in.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
