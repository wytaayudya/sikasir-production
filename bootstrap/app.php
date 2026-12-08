<?php

use App\Http\Middleware\EnsureKasirAccess;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->validateCsrfTokens(except: ['webhooks/qris']);
        $middleware->alias([
            'role.kasir' => EnsureRole::class.':kasir',
            'role.distributor' => EnsureRole::class.':distributor',
            'role.admin' => EnsureRole::class.':admin',
            'kasir.access' => EnsureKasirAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
