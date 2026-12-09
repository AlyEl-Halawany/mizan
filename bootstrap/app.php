<?php

use App\Exceptions\DomainRuleViolation;
use App\Exceptions\InvalidTransition;
use App\Exceptions\RemittanceRejected;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\AuthenticateApiKey;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        channels: __DIR__.'/../routes/channels.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'api.key' => AuthenticateApiKey::class,
            'role' => EnsureRole::class,
            'request.id' => AssignRequestId::class,
        ]);

        $middleware->web(append: [AssignRequestId::class]);
        $middleware->api(append: [AssignRequestId::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (InvalidTransition $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'error' => ['code' => 'invalid_transition', 'message' => $exception->getMessage()],
                ], 409);
            }
        });

        $exceptions->render(function (DomainRuleViolation $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'error' => [
                        'code' => 'rule_violation',
                        'message' => $exception->getMessage(),
                        'details' => $exception instanceof RemittanceRejected ? $exception->errors : [],
                    ],
                ], 422);
            }
        });
    })->create();
