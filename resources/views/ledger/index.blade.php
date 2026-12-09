@extends('layouts.app')

@section('title', 'Ledger')

@section('content')
    <div class="page-head">
        <h1>Ledger</h1>
        <span class="sub">Double-entry, in piastres</span>
    </div>

    <div class="split" style="margin-top:16px;">
        <div class="card flush">
            <div class="card-head"><h2>Recent postings</h2></div>
            <table>
                <thead>
                    <tr><th>When</th><th>Account</th><th>Description</th><th class="num">Amount</th></tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="mono small">{{ $entry->occurred_at?->format('d M, H:i') }}</td>
                            <td class="mono small">{{ $entry->account->code }}</td>
                            <td class="small">{{ $entry->description }}</td>
                            <td class="num small">{{ $entry->direction->value === 'debit' ? '+' : '-' }}{{ money_plain($entry->amount_piastres) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">Nothing posted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card flush">
            <div class="card-head"><h2>Trial balance</h2></div>
            <table>
                <thead><tr><th>Account</th><th>Type</th><th class="num">Balance</th></tr></thead>
                <tbody>
                    @foreach ($accounts as $account)
                        <tr>
                            <td class="mono small">{{ $account['code'] }}</td>
                            <td class="small muted">{{ $account['type'] }}</td>
                            <td class="num">{{ money_plain($account['balance_piastres']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
