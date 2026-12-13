<?php

use App\Http\Controllers\Admin\Dictionaries\CargoTypeController;
use App\Http\Controllers\Admin\Dictionaries\CurrencyController;
use App\Http\Controllers\Admin\Dictionaries\DeliveryTypeController;
use App\Http\Controllers\Admin\Dictionaries\ServiceController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\LocaleController;
use App\Models\CargoType;
use App\Models\Currency;
use App\Models\DeliveryType;
use App\Models\Service;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');

    Route::trash('services', Service::class);
    Route::resource('services', ServiceController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->whereNumber('service');

    Route::trash('delivery-types', DeliveryType::class);
    Route::resource('delivery-types', DeliveryTypeController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->whereNumber('delivery_type');

    Route::trash('cargo-types', CargoType::class);
    Route::resource('cargo-types', CargoTypeController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->whereNumber('cargo_type');

    Route::trash('currencies', Currency::class);
    Route::resource('currencies', CurrencyController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->whereNumber('currency');
});
