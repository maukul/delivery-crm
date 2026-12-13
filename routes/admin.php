<?php

use App\Http\Controllers\Admin\Dictionaries\CurrencyController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\LocaleController;
use App\Models\Currency;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');

    Route::trash('currencies', Currency::class);
    Route::resource('currencies', CurrencyController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->whereNumber('currency');
});
