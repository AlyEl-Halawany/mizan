@extends('layouts.app')

@section('title', 'Tariffs')

@section('content')
    <div class="page-head">
        <h1>Tariffs</h1>
        <span class="sub">What a shipment costs before it is booked</span>
    </div>

    <div class="card flush" style="margin-top:16px;">
        <table>
            <thead>
                <tr>
                    <th>Tariff</th>
                    <th>Zone</th>
                    <th class="num">Base</th>
                    <th class="num">Per kg</th>
                    <th class="num">COD</th>
                    <th class="num">Insurance</th>
                    <th>Weight band</th>
                    <th>Effective</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tariffs as $tariff)
                    <tr>
                        <td>{{ $tariff->name }}</td>
                        <td class="mono small">{{ $tariff->zone?->code ?? 'all zones' }}</td>
                        <td class="num">{{ money_plain($tariff->base_fee_piastres) }}</td>
                        <td class="num">{{ money_plain($tariff->per_kg_piastres) }}</td>
                        <td class="num">{{ number_format($tariff->cod_fee_bps / 100, 2) }}%</td>
                        <td class="num">{{ number_format($tariff->insurance_fee_bps / 100, 2) }}%</td>
                        <td class="small">{{ number_format($tariff->min_weight_g) }} g - {{ $tariff->max_weight_g ? number_format($tariff->max_weight_g).' g' : 'no cap' }}</td>
                        <td class="small muted">
                            {{ $tariff->effective_from?->format('d M Y') }}
                            @if ($tariff->effective_to) &rarr; {{ $tariff->effective_to->format('d M Y') }} @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">No tariffs configured.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
