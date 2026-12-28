<?php

use App\Actions\Trash\MoveToTrash;
use App\Exceptions\TrashActionDenied;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

/**
 * Run the callback once, right after the first query whose SQL holds all the
 * parts: what another request committed at that moment.
 *
 * @param  list<string>  $parts
 */
function meanwhile(array $parts, Closure $callback): void
{
    $done = false;

    DB::listen(function (QueryExecuted $query) use ($parts, $callback, &$done): void {
        if ($done || array_any($parts, fn (string $part): bool => ! str_contains($query->sql, $part))) {
            return;
        }

        $done = true;
        $callback();
    });
}

/**
 * Another request moves the record to the trash right after this one has
 * checked that the record is active, with a query that holds the text.
 */
function trashedAfterTheCheck(Model $record, string $query): void
{
    meanwhile([$query, "from \"{$record->getTable()}\"", '"deleted_at" is null'], fn () => app(MoveToTrash::class)->handle($record::class, $record->getKey()));
}
