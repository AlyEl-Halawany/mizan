@extends('layouts.app')

@section('title', $remittance->reference)

@section('content')
    <div class="page-head">
        <h1 class="mono" style="font-size:17px;">{{ $remittance->reference }}</h1>
        <span class="sub">{{ $remittance->carrier?->name }} &middot; {{ $remittance->statement_date?->format('d M Y') }}</span>
        <div class="page-actions">
            <span class="row small muted" title="Lines update as they are matched"><span class="live-dot" id="live-dot"></span> live</span>
            <a class="btn small" href="{{ route('reconciliation.statement', $remittance) }}">Download statement CSV</a>
        </div>
    </div>

    <div class="grid cols-4" style="margin:16px 0;">
        <div class="card kpi">
            <div class="eyebrow">Lines</div>
            <div class="value">{{ $remittance->row_count }}</div>
            <div class="note">{{ $remittance->importer?->name ?? 'System' }} imported this</div>
        </div>
        <div class="card kpi">
            <div class="eyebrow">Collected</div>
            <div class="value">{{ money_plain($remittance->total_collected_piastres) }}</div>
            <div class="note">cash the carrier says it took</div>
        </div>
        <div class="card kpi">
            <div class="eyebrow">Carrier fee</div>
            <div class="value">{{ money_plain($remittance->total_fee_piastres) }}</div>
            <div class="note">deducted before remitting</div>
        </div>
        <div class="card kpi">
            <div class="eyebrow">Net to merchant</div>
            <div class="value">{{ money_plain($remittance->total_net_piastres) }}</div>
            <div class="note">what should have arrived</div>
        </div>
    </div>

    <div class="card flush">
        <div class="card-head">
            <h2>Lines</h2>
            <span class="spacer"></span>
            <span class="small muted" id="exception-count">{{ $remittance->exceptionCount() }} open exceptions</span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Shipment</th>
                    <th class="num">Collected</th>
                    <th class="num">Fee</th>
                    <th class="num">Net</th>
                    <th class="num">Variance</th>
                    <th>Match</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="lines">
                @foreach ($remittance->lines->sortBy('id') as $line)
                    <tr id="line-{{ $line->id }}">
                        <td class="mono">{{ $line->shipment_reference }}</td>
                        <td class="num">{{ money_plain($line->collected_piastres) }}</td>
                        <td class="num">{{ money_plain($line->fee_piastres) }}</td>
                        <td class="num">{{ money_plain($line->net_piastres) }}</td>
                        <td class="num {{ $line->variance_piastres < 0 ? 'strong' : '' }}">{{ money_plain($line->variance_piastres) }}</td>
                        <td data-role="match">
                            @include('partials.badge', ['label' => $line->match_status->label(), 'tone' => $line->match_status->tone()])
                        </td>
                        <td>
                            @if ($line->match_status->isException())
                                @if ($line->isResolved())
                                    <span class="small muted" title="{{ $line->resolution_note }}">resolved</span>
                                @else
                                    <form method="POST" action="{{ route('reconciliation.resolve', [$remittance, $line]) }}" class="row">
                                        @csrf
                                        <input type="text" name="note" placeholder="Why is this line fine?" required style="min-width:180px;">
                                        <button type="submit" class="btn small">Resolve</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
