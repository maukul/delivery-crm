<?php

use App\Support\Translations\Translations;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\District;
use Tests\Fixtures\Models\Region;
use Tests\Fixtures\Models\Shipment;

it('creates ten valid records', function (Closure $factory, string $model) {
    /** @var Factory<Model> $records */
    $records = $factory();
    $records->count(10)->create();

    expect($model::count())->toBe(10);

    $model::all()->each(fn (Model $record) => expect($record->name)->toBeInstanceOf(Translations::class));
})->with([
    'countries' => [fn () => Country::factory(), Country::class],
    'countries with required locales only' => [fn () => Country::factory()->onlyRequiredLocales(), Country::class],
    'regions' => [fn () => Region::factory(), Region::class],
    'regions with required locales only' => [fn () => Region::factory()->onlyRequiredLocales(), Region::class],
    'districts' => [fn () => District::factory(), District::class],
]);

it('creates ten shipments that refer to countries and regions', function () {
    Shipment::factory()->count(5)->create();
    Shipment::factory()->count(5)->forRegion(Region::factory()->create())->create();

    expect(Shipment::count())->toBe(10)
        ->and(Shipment::whereNotNull('fixture_region_id')->count())->toBe(5);
});
