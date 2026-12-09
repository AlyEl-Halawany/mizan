<?php

namespace App\Http\Controllers\Console;

use App\Enums\ApiScope;
use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiKeyController extends Controller
{
    public function index(Request $request): View
    {
        return view('settings.api-keys', [
            'keys' => ApiKey::query()
                ->where('merchant_id', $request->user()->merchant_id)
                ->orderByDesc('id')
                ->get(),
            'scopes' => ApiScope::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['string', 'in:'.implode(',', ApiScope::values())],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        [, $plain] = ApiKey::issue(
            merchant: $request->user()->merchant,
            name: $data['name'],
            scopes: $data['scopes'],
            expiresAt: isset($data['expires_in_days']) ? now()->addDays((int) $data['expires_in_days']) : null,
        );

        return redirect()
            ->route('settings.api-keys')
            ->with('status', 'API key created. Copy it now, it is not shown again.')
            ->with('plain_key', $plain);
    }

    public function destroy(Request $request, ApiKey $apiKey): RedirectResponse
    {
        abort_unless($apiKey->merchant_id === $request->user()->merchant_id, 404);

        if ($apiKey->revoked_at === null) {
            $apiKey->forceFill(['revoked_at' => now()])->save();
        }

        return back()->with('status', "Key {$apiKey->name} revoked.");
    }
}
