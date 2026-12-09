@extends('layouts.app')

@section('title', 'Shipments')

@section('content')
    <div class="page-head">
        <h1>Shipments</h1>
        <span class="sub">{{ $shipments->total() }} on this account</span>
    </div>

    <div class="card" style="margin:16px 0;">
        <form method="GET" action="{{ route('shipments.index') }}" class="filters">
            <div class="field">
                <label for="q">Search</label>
                <input id="q" type="text" name="q" value="{{ request('q') }}" placeholder="Reference, recipient or phone">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Any status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="governorate">Governorate</label>
                <select id="governorate" name="governorate">
                    <option value="">Anywhere</option>
                    @foreach ($governorates as $governorate)
                        <option value="{{ $governorate }}" @selected(request('governorate') === $governorate)>{{ $governorate }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">Filter</button>
            <a class="btn" href="{{ route('shipments.index') }}">Reset</a>
        </form>
    </div>

    <div class="card flush">
        <table>
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Recipient</th>
                    <th>Destination</th>
                    <th>Status</th>
                    <th>Attempts</th>
                    <th class="num">COD</th>
                    <th class="num">Fee</th>
                    <th>Booked</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($shipments as $shipment)
                    <tr>
                        <td class="mono"><a href="{{ route('shipments.show', $shipment->reference) }}">{{ $shipment->reference }}</a></td>
                        <td>{{ $shipment->recipient_name }}<div class="muted small">{{ $shipment->recipient_phone }}</div></td>
                        <td>{{ $shipment->city }}<div class="muted small">{{ $shipment->governorate }}</div></td>
                        <td>@include('partials.badge', ['label' => $shipment->status->label(), 'tone' => $shipment->status->tone()])</td>
                        <td class="small">{{ $shipment->delivery_attempts }}</td>
                        <td class="num">{{ money_plain($shipment->cod_amount_piastres) }}</td>
                        <td class="num">{{ money_plain($shipment->total_fee_piastres) }}</td>
                        <td class="small muted">{{ $shipment->created_at?->format('d M, H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">Nothing matches those filters.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="pagination">{{ $shipments->links('pagination::simple-default') }}</div>
    </div>
@endsection
