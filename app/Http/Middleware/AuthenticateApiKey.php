<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next, ?string $scope = null): Response
    {
        $bearer = $request->bearerToken();

        if ($bearer === null || ! str_contains($bearer, '.')) {
            return $this->reject('A bearer API key is required.', 401);
        }

        $key = ApiKey::query()
            ->with('merchant')
            ->where('prefix', Str::before($bearer, '.'))
            ->first();

        if (! $key instanceof ApiKey || ! $key->matches($bearer)) {
            return $this->reject('The API key is not recognised.', 401);
        }

        if (! $key->isActive()) {
            return $this->reject('The API key has been revoked or has expired.', 401);
        }

        if ($key->merchant === null || $key->merchant->status !== 'active') {
            return $this->reject('The merchant account is not active.', 403);
        }

        if ($scope !== null && ! $key->hasScope($scope)) {
            return $this->reject("This key does not carry the [{$scope}] scope.", 403);
        }

        $key->forceFill(['last_used_at' => now()])->save();

        $request->attributes->set('merchant', $key->merchant);
        $request->attributes->set('api_key', $key);

        return $next($request);
    }

    private function reject(string $message, int $status): JsonResponse
    {
        return response()->json(['error' => ['code' => 'unauthorized', 'message' => $message]], $status);
    }
}
