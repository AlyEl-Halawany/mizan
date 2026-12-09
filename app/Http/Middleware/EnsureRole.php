<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();

        abort_if($user === null, 403);

        $role = $user->role;

        $allowed = match ($ability) {
            'shipments' => $role->canManageShipments(),
            'money' => $role->canManageMoney(),
            'settings' => $role->canManageSettings(),
            default => false,
        };

        abort_unless($allowed, 403, 'Your role cannot do that.');

        return $next($request);
    }
}
