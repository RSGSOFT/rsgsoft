<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'admin.locale' => SetAdminLocale::class,
        ]);

        // Trusted proxies (TRUSTED_PROXIES -> config('app.trusted_proxies')) are applied in
        // AppServiceProvider::boot() via TrustProxies::at(), the same setter trustProxies(at:) uses.
        // This callback runs when the HTTP kernel is resolved, before the .env file and config
        // are loaded, so neither config() nor env() is reliable here.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
