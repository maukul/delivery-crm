<?php

use Illuminate\Support\Facades\Route;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\District;
use Tests\Fixtures\Models\Region;

Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::trash('countries', Country::class);
    Route::get('countries/{country}', fn (Country $country) => $country)
        ->whereNumber('country')
        ->name('countries.show');

    Route::trash('regions', Region::class);

    // Permission names with a prefix of their own, as in a section of the menu.
    Route::trash('districts', District::class, abilities: 'fixture.districts');
});
