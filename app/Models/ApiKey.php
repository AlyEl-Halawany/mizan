<?php

namespace App\Models;

use Database\Factories\ApiKeyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    /** @use HasFactory<ApiKeyFactory> */
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'name',
        'prefix',
        'hash',
        'scopes',
        'last_used_at',
        'expires_at',
        'revoked_at',
    ];

    protected $hidden = ['hash'];

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * Issue a new key. The plaintext value is returned once and never stored.
     *
     * @param  array<int, string>  $scopes
     * @return array{0: self, 1: string}
     */
    public static function issue(Merchant $merchant, string $name, array $scopes, ?Carbon $expiresAt = null): array
    {
        $prefix = 'mz_'.Str::lower(Str::random(8));
        $plain = $prefix.'.'.Str::random(40);

        $key = static::create([
            'merchant_id' => $merchant->id,
            'name' => $name,
            'prefix' => $prefix,
            'hash' => hash('sha256', $plain),
            'scopes' => $scopes,
            'expires_at' => $expiresAt,
        ]);

        return [$key, $plain];
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes ?? [], true);
    }

    public function matches(string $plain): bool
    {
        return hash_equals($this->hash, hash('sha256', $plain));
    }
}
