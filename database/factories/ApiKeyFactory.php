<?php

namespace Database\Factories;

use App\Enums\ApiScope;
use App\Models\ApiKey;
use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ApiKey> */
class ApiKeyFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $prefix = 'mz_'.Str::lower(Str::random(8));

        return [
            'merchant_id' => Merchant::factory(),
            'name' => 'Test key',
            'prefix' => $prefix,
            'hash' => hash('sha256', $prefix.'.secret'),
            'scopes' => ApiScope::values(),
            'last_used_at' => null,
            'expires_at' => null,
            'revoked_at' => null,
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn () => ['revoked_at' => now()]);
    }

    /** @param array<int, string> $scopes */
    public function scopes(array $scopes): static
    {
        return $this->state(fn () => ['scopes' => $scopes]);
    }
}
