<?php

use Illuminate\Support\Facades\Route;
use Tests\Fixtures\Http\CountryRequest;
use Tests\Fixtures\Http\RegionRequest;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Region;

Route::prefix('test/translations')->name('test.translations.')->group(function () {
    Route::post('countries', fn (CountryRequest $request) => Country::create([
        'code' => 'UA',
        ...$request->validated(),
    ]))->name('countries.store');

    Route::put('countries/{country}', fn (CountryRequest $request, Country $country) => tap($country)
        ->update($request->validated()))->name('countries.update');

    Route::post('regions', fn (RegionRequest $request) => Region::create([
        'code' => 'KY',
        ...$request->validated(),
    ]))
        ->name('regions.store');
});
