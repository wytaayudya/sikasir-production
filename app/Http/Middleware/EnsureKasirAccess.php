<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKasirAccess
{
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isKasir()) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $allowed = match ($scope) {
            'pos' => $user->hasPosAccess(),
            'admin' => $user->hasAdminAccess(),
            default => false,
        };

        if (! $allowed) {
            abort(403, 'Akun kasir Anda tidak memiliki hak akses untuk mode ini.');
        }

        return $next($request);
    }
}
