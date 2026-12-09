<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\BrowserTestCase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

pest()->extend(BrowserTestCase::class)
    ->use(RefreshDatabase::class)
    ->group('browser')
    ->in('Browser');

/**
 * Turn on CSRF verification, which Laravel skips while running unit tests.
 *
 * The environment switches to `local`, so admin routes stay available.
 */
function enableCsrf(): void
{
    app()->detectEnvironment(fn () => 'local');
}

/**
 * Register throwaway routes inside the admin route group.
 */
function adminTestRoutes(Closure $routes): void
{
    Route::middleware(['web', 'admin'])->prefix('admin')->group($routes);
}
