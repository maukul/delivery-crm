<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * Admin pages that exist only for tests. Their components live in
 * tests/Fixtures/js/pages and ship only in the testing build.
 */
Route::prefix('admin/test')->name('admin.test.')->middleware('admin')->group(function () {
    Route::get('probe', fn () => Inertia::render('Probe', ['title' => 'Probe page']))->name('probe');
    Route::patch('probe', fn () => response()->noContent())->name('probe.update');
});
