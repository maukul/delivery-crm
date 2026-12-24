<?php

use App\Http\Controllers\Admin\Dictionaries\CargoTypeController;
use App\Http\Controllers\Admin\Dictionaries\CurrencyController;
use App\Http\Controllers\Admin\Dictionaries\DeliveryTypeController;
use App\Http\Controllers\Admin\Dictionaries\ServiceController;
use App\Http\Controllers\Admin\Geo\CountryController;
use App\Http\Controllers\Admin\Geo\DistrictController;
use App\Http\Controllers\Admin\Geo\LookupController;
use App\Http\Controllers\Admin\Geo\RegionController;
use App\Http\Controllers\Admin\Geo\SettlementController;
use App\Http\Controllers\Admin\Geo\StreetController;
use App\Http\Controllers\Admin\Geo\StreetTypeController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\LocaleController;
use App\Models\CargoType;
use App\Models\Currency;
use App\Models\DeliveryType;
use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use App\Models\Service;
use App\Support\Geo\GeoAbilities;
use App\Support\Geo\Lookup;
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

    Route::prefix('geo')->name('geo.')->group(function () {
        $resources = [
            'countries' => [Country::class, CountryController::class, 'country'],
            'regions' => [Region::class, RegionController::class, 'region'],
            'districts' => [District::class, DistrictController::class, 'district'],
            'settlements' => [Settlement::class, SettlementController::class, 'settlement'],
            'street-types' => [StreetType::class, StreetTypeController::class, 'street_type'],
            'streets' => [Street::class, StreetController::class, 'street'],
        ];

        foreach ($resources as $resource => [$model, $controller, $parameter]) {
            $abilities = GeoAbilities::for($resource);

            Route::trash($resource, $model, abilities: "geo.{$resource}");
            Route::resource($resource, $controller)
                ->except('destroy')
                ->whereNumber($parameter)
                ->middlewareFor(['index', 'show'], "admin.can:{$abilities['view']}")
                ->middlewareFor(['create', 'store'], "admin.can:{$abilities['create']}")
                ->middlewareFor(['edit', 'update'], "admin.can:{$abilities['update']}");
        }
    });

    Route::prefix('geo/lookup')->name('geo.lookup.')->controller(LookupController::class)->group(function () {
        Route::get('postal-codes', 'postalCodes')->name('postal-codes');
        Route::get('settlements/{settlement}/postal-code', 'primaryPostalCode')->name('primary-postal-code')->whereNumber('settlement');
        Route::post('settlements', 'storeSettlement')->name('settlements.store')->middleware('admin.can:'.GeoAbilities::QUICK_CREATE);
        Route::get('{kind}', 'search')->name('search')->whereIn('kind', Lookup::KINDS);
        Route::get('{kind}/{id}', 'show')->name('show')->whereIn('kind', Lookup::KINDS)->whereNumber('id');
    });
});
