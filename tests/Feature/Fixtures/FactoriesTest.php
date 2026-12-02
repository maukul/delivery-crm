<?php

use App\Support\Translations\Translations;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Region;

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
]);
