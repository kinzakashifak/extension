<?php

use App\Http\Middleware\VerifyRole;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/extension.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => VerifyRole::class,
            'authorized' => EnsureUserIsActive::class,
            'monitoring.token' => \App\Http\Middleware\ValidateMonitoringToken::class,
            'check.app.version' => \App\Http\Middleware\CheckAppVersion::class,
            'extension.client' => \App\Http\Middleware\ValidateExtensionClient::class,
            'proxy.node' => \App\Http\Middleware\ValidateProxyNodeToken::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'webhook/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
