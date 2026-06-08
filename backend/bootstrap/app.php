<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        channels: __DIR__ . '/../routes/channels.php',
        health: '/healthz',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'tenant'     => \App\Http\Middleware\ResolveTenant::class,
            'plan'       => \App\Http\Middleware\EnforcePlanLimits::class,
            'idempotent' => \App\Http\Middleware\IdempotencyKey::class,
            'audit'      => \App\Http\Middleware\AuditRequest::class,
        ]);

        $middleware->statefulApi(); // Sanctum SPA cookie auth for admin.mypos.com

        $middleware->throttleApi('600,1');
    })
    ->withProviders([
        \App\Providers\TenancyServiceProvider::class,
    ])
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn ($r) => $r->is('api/*') || $r->expectsJson());
    })
    ->create();
