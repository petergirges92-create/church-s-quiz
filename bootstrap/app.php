<?php

use App\Http\Middleware\CheckMaintenanceMode;
use App\Http\Middleware\EnsureAdminIsActive;
use App\Http\Middleware\RequireClientFingerprint;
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
        $middleware->web(append: [
            RequireClientFingerprint::class,
        ]);

        $middleware->alias([
            'admin.active' => EnsureAdminIsActive::class,
            'maintenance.check' => CheckMaintenanceMode::class,
        ]);

        // FIX: unauthenticated admin requests must redirect to our
        // hidden admin login route, not the default "login" route
        // name (which doesn't exist in this project at all).
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
