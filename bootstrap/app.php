<?php

use App\Http\Middleware\EnsureAdminAvailable;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetAdminLocale;
use App\Support\Admin\AdminErrorPage;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Error pages read the language before a session exists, so the cookie is not encrypted.
        $middleware->encryptCookies(except: [SetAdminLocale::COOKIE]);

        $middleware->alias(['admin.can' => EnsurePermission::class]);

        $middleware->group('admin', [
            EnsureAdminAvailable::class,
            SetAdminLocale::class,
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Inertia::handleExceptionsUsing(new AdminErrorPage);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
