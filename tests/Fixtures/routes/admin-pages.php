<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Tests\Fixtures\FixtureMenuServiceProvider;

/*
 * Admin pages that exist only for tests. Their components live in
 * tests/Fixtures/js/pages and ship only in the testing build.
 */
Route::prefix('admin/test')->name('admin.test.')->middleware('admin')->group(function () {
    Route::get('probe', fn () => Inertia::render('Probe', ['title' => 'Probe page']))->name('probe');
    Route::patch('probe', fn () => response()->noContent())->name('probe.update');
    Route::get('page-actions/{count}', fn (int $count) => Inertia::render('PageActions', [
        'title' => 'Page with actions',
        'actionCount' => $count,
    ]))->whereIn('count', ['2', '3'])->name('page-actions');

    foreach (range(1, FixtureMenuServiceProvider::LONG_MENU_SIZE) as $number) {
        Route::get("long-menu/{$number}", fn () => Inertia::render('Probe', ['title' => "Long menu item {$number}"]))
            ->name("long-menu.{$number}");
    }
});

/*
 * List pages of the fixture entities, linked from the fixture menu.
 */
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('countries', fn () => Inertia::render('Probe', ['title' => 'Countries']))->name('countries.index');
    Route::get('regions', fn () => Inertia::render('Probe', ['title' => 'Regions']))->name('regions.index');
});
