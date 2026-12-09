<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Console') &middot; Mizan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    data-merchant-id="{{ auth()->user()?->merchant_id }}"
    data-page="{{ request()->routeIs('shipments.show') ? 'shipment' : (request()->routeIs('reconciliation.show') ? 'reconciliation' : '') }}"
    data-shipment-reference="{{ $shipment->reference ?? '' }}"
    data-remittance-id="{{ $remittance->id ?? '' }}"
    data-user-id="{{ auth()->id() }}"
>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">Mizan <span>COD settlement</span></div>
            <nav class="nav">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}">Overview</a>
                <a href="{{ route('shipments.index') }}" class="{{ request()->routeIs('shipments.*') ? 'is-active' : '' }}">Shipments</a>
                <a href="{{ route('reconciliation.index') }}" class="{{ request()->routeIs('reconciliation.*') ? 'is-active' : '' }}">Reconciliation</a>
                <a href="{{ route('ledger.index') }}" class="{{ request()->routeIs('ledger.*') ? 'is-active' : '' }}">Ledger</a>
                <a href="{{ route('settings.tariffs') }}" class="{{ request()->routeIs('settings.tariffs') ? 'is-active' : '' }}">Tariffs</a>
                <a href="{{ route('settings.api-keys') }}" class="{{ request()->routeIs('settings.api-keys') ? 'is-active' : '' }}">API keys</a>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="btn small">Sign out</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="shell">
        @include('partials.flash')
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
