<?php

namespace App\Providers;

use App\Domain\Carriers\CarrierGateway;
use App\Domain\Carriers\StubCarrierGateway;
use App\Models\ApiKey;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CarrierGateway::class, function () {
            return match (config('services.carrier.driver')) {
                default => new StubCarrierGateway,
            };
        });
    }

    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            /** @var ApiKey|null $key */
            $key = $request->attributes->get('api_key');

            return Limit::perMinute((int) config('services.carrier.rate_limit', 120))
                ->by($key?->id ?? $request->ip());
        });

        RateLimiter::for('webhooks', function (Request $request) {
            return Limit::perMinute(600)->by($request->ip());
        });
    }
}
