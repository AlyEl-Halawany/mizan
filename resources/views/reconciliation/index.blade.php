@extends('layouts.app')

@section('title', 'Reconciliation')

@section('content')
    <div class="page-head">
        <h1>Reconciliation</h1>
        <span class="sub">{{ $totals['imported'] }} statements &middot; {{ $totals['open_exceptions'] }} open exceptions</span>
    </div>

    <div class="split" style="margin-top:16px;">
        <div class="card flush">
            <div class="card-head"><h2>Carrier statements</h2></div>
            <table>
                <thead>
                    <tr>
                        <th>Statement</th>
                        <th>Carrier</th>
                        <th>Date</th>
                        <th class="num">Rows</th>
                        <th class="num">Net</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($remittances as $remittance)
                        <tr>
                            <td class="mono"><a href="{{ route('reconciliation.show', $remittance) }}">{{ $remittance->reference }}</a></td>
                            <td class="mono small">{{ $remittance->carrier?->code }}</td>
                            <td class="small">{{ $remittance->statement_date?->format('d M Y') }}</td>
                            <td class="num small">{{ $remittance->row_count }}</td>
                            <td class="num">{{ money_plain($remittance->total_net_piastres) }}</td>
                            <td>
                                @php
                                    $tone = match ($remittance->status) {
                                        'reconciled' => 'success',
                                        'exceptions' => 'warning',
                                        default => 'neutral',
                                    };
                                @endphp
                                @include('partials.badge', ['label' => ucfirst($remittance->status), 'tone' => $tone])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No statements imported yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="pagination">{{ $remittances->links('pagination::simple-default') }}</div>
        </div>

        <div class="card">
            <div class="eyebrow">Import a statement</div>
            <p class="small muted" style="margin:8px 0 14px;">
                CSV with the columns <span class="mono">shipment_reference, collected, fee, net</span>.
                A file with any bad row is rejected whole, so a statement never half lands.
            </p>
            <form method="POST" action="{{ route('reconciliation.store') }}" enctype="multipart/form-data" class="stack">
                @csrf
                <div class="field">
                    <label for="carrier_code">Carrier</label>
                    <select id="carrier_code" name="carrier_code">
                        @foreach ($carriers as $carrier)
                            <option value="{{ $carrier->code }}">{{ $carrier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="reference">Statement reference</label>
                    <input id="reference" type="text" name="reference" value="{{ old('reference') }}" placeholder="NILE-2026-12-A" required>
                </div>
                <div class="field">
                    <label for="statement_date">Statement date</label>
                    <input id="statement_date" type="date" name="statement_date" value="{{ old('statement_date', now()->toDateString()) }}" required>
                </div>
                <div class="field">
                    <label for="file">CSV file</label>
                    <input id="file" type="file" name="file" accept=".csv,text/csv" required>
                </div>
                <button type="submit" class="btn primary">Import and match</button>
            </form>
        </div>
    </div>
@endsection
