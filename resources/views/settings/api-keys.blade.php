@extends('layouts.app')

@section('title', 'API keys')

@section('content')
    <div class="page-head">
        <h1>API keys</h1>
        <span class="sub">Scoped keys for the merchant API</span>
    </div>

    @if (session('plain_key'))
        <div class="card" style="margin:16px 0;">
            <div class="eyebrow">New key, shown once</div>
            <p class="small muted" style="margin:8px 0 10px;">Send it as <span class="mono">Authorization: Bearer &lt;key&gt;</span>. Only a hash is stored, so this cannot be shown again.</p>
            <span class="code">{{ session('plain_key') }}</span>
        </div>
    @endif

    <div class="split" style="margin-top:16px;">
        <div class="card flush">
            <div class="card-head"><h2>Issued keys</h2></div>
            <table>
                <thead>
                    <tr><th>Name</th><th>Prefix</th><th>Scopes</th><th>Last used</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($keys as $key)
                        <tr>
                            <td>{{ $key->name }}</td>
                            <td class="mono small">{{ $key->prefix }}</td>
                            <td class="small">{{ implode(', ', $key->scopes ?? []) }}</td>
                            <td class="small muted">{{ $key->last_used_at?->diffForHumans() ?? 'never' }}</td>
                            <td>
                                @include('partials.badge', [
                                    'label' => $key->isActive() ? 'Active' : 'Revoked',
                                    'tone' => $key->isActive() ? 'success' : 'danger',
                                ])
                            </td>
                            <td>
                                @if ($key->isActive())
                                    <form method="POST" action="{{ route('settings.api-keys.destroy', $key) }}" class="inline" onsubmit="return confirm('Revoke this key?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn small danger">Revoke</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No keys issued yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card">
            <div class="eyebrow">Issue a key</div>
            <form method="POST" action="{{ route('settings.api-keys.store') }}" class="stack" style="margin-top:12px;">
                @csrf
                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" type="text" name="name" placeholder="Warehouse integration" required>
                </div>
                <div class="field">
                    <label>Scopes</label>
                    @foreach ($scopes as $scope)
                        <label class="row small" style="font-weight:400;">
                            <input type="checkbox" name="scopes[]" value="{{ $scope->value }}" style="width:auto;" checked>
                            <span class="mono">{{ $scope->value }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="field">
                    <label for="expires_in_days">Expires in (days, optional)</label>
                    <input id="expires_in_days" type="number" name="expires_in_days" min="1" max="365" placeholder="90">
                </div>
                <button type="submit" class="btn primary">Create key</button>
            </form>
        </div>
    </div>
@endsection
