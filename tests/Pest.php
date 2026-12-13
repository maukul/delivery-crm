<?php

use App\Exceptions\TrashActionDenied;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Inertia\Support\SessionKey;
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

/**
 * Assert that the response leaves one toast of this tone whose message contains every given text.
 */
function assertToast(TestResponse $response, string $tone, string ...$contains): void
{
    $response->assertSessionHas(SessionKey::FLASH_DATA);

    $toasts = session(SessionKey::FLASH_DATA)['toasts'] ?? [];

    expect($toasts)->toHaveCount(1)
        ->and($toasts[0]['tone'])->toBe($tone);

    foreach ($contains as $text) {
        expect($toasts[0]['message'])->toContain($text);
    }
}

/**
 * Headers of a visit made by the Inertia client of the current build.
 *
 * @return array<string, string>
 */
function inertiaVisitHeaders(): array
{
    return [
        'X-Inertia' => 'true',
        'X-Requested-With' => 'XMLHttpRequest',
        'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(Request::create('/admin')),
    ];
}

/**
 * Run the action and return the denial it raised.
 */
function trashDenial(Closure $action): TrashActionDenied
{
    try {
        $action();
    } catch (TrashActionDenied $denial) {
        return $denial;
    }

    throw new RuntimeException('The action was not denied.');
}
