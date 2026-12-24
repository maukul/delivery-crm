<?php

use App\Support\Admin\PermissionChecker;
use App\Support\Admin\Toast;
use App\Support\Geo\GeoAbilities;
use App\Support\Geo\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Tests\Fixtures\FixtureMenuServiceProvider;
use Tests\Fixtures\Http\CountryController;
use Tests\Fixtures\Http\FieldsDemoController;

/*
 * Admin pages that exist only for tests. Their components live in
 * tests/Fixtures/js/pages and ship only in the testing build.
 */
Route::prefix('admin/test')->name('admin.test.')->middleware('admin')->group(function () {
    Route::get('probe', fn () => Inertia::render('Probe', ['title' => 'Probe page']))->name('probe');
    Route::get('403', fn () => abort(403))->name('403');
    Route::get('guarded', fn () => response()->noContent(200))->middleware('admin.can:test.guarded')->name('guarded');
    Route::post('guarded', fn () => response()->noContent())->middleware('admin.can:test.guarded')->name('guarded.store');
    Route::get('410', fn () => abort(410))->name('410');
    Route::get('500', fn () => throw new RuntimeException('secret-detail'))->name('500');
    Route::get('503', fn () => abort(503))->name('503');
    Route::post('post-only', fn () => response()->noContent())->name('post-only');
    Route::post('validated', fn (Request $request) => $request->validate(['name' => 'required']))->name('validated');
    Route::get('toasts', function (Request $request) {
        $tones = array_filter(explode(',', (string) $request->query('tones')));
        $label = (string) $request->query('label', 'first');

        foreach ($tones as $index => $tone) {
            Toast::push($tone, sprintf('%s %s %d', $label, $tone, $index + 1));
        }

        return Inertia::render('Toasts', ['title' => 'Toasts']);
    })->name('toasts');
    Route::patch('probe', fn () => response()->noContent())->name('probe.update');
    Route::get('page-actions/{count}', fn (int $count) => Inertia::render('PageActions', [
        'title' => 'Page with actions',
        'actionCount' => $count,
    ]))->whereIn('count', ['2', '3'])->name('page-actions');

    Route::get('fields-demo', [FieldsDemoController::class, 'edit'])->name('fields-demo.edit');
    Route::put('fields-demo', [FieldsDemoController::class, 'update'])->name('fields-demo.update');
    Route::get('geo-lookup-demo', fn (Request $request, PermissionChecker $can) => Inertia::render('GeoLookupDemo', [
        'title' => 'Geo lookup',
        'action' => route('admin.test.geo-lookup-demo.store'),
        'settlement' => $request->filled('settlement') ? Lookup::show('settlements', $request->integer('settlement')) : null,
        'addSettlementUrl' => $can->allows(GeoAbilities::QUICK_CREATE) ? route('admin.geo.lookup.settlements.store') : null,
    ]))->name('geo-lookup-demo');
    Route::post('geo-lookup-demo', fn (Request $request) => $request->validate(['note' => 'required']))->name('geo-lookup-demo.store');
    Route::get('wide-table', fn () => Inertia::render('WideTable', ['title' => 'Wide table']))->name('wide-table');
    Route::get('cities', fn () => Inertia::render('Probe', ['title' => 'Cities']))->name('cities');
    Route::get('streets', fn () => Inertia::render('Probe', ['title' => 'Streets']))->name('streets');

    foreach (range(1, FixtureMenuServiceProvider::LONG_MENU_SIZE) as $number) {
        Route::get("long-menu/{$number}", function () use ($number) {
            // A slow page keeps the progress bar on screen long enough to see it.
            if (config('fixtures.slow_pages')) {
                usleep(600_000);
            }

            return Inertia::render('Probe', ['title' => "Long menu item {$number}"]);
        })->name("long-menu.{$number}");
    }
});

/*
 * List pages of the fixture entities, linked from the fixture menu.
 */
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('countries', [CountryController::class, 'index'])->name('countries.index');
    Route::get('countries/create', [CountryController::class, 'create'])->name('countries.create');
    Route::post('countries', [CountryController::class, 'store'])->name('countries.store');
    Route::get('countries/{country}/edit', [CountryController::class, 'edit'])->whereNumber('country')->name('countries.edit');
    Route::put('countries/{country}', [CountryController::class, 'update'])->whereNumber('country')->name('countries.update');
    Route::get('regions', fn () => Inertia::render('Probe', ['title' => __('fixtures.menu.regions')]))->name('regions.index');
});
