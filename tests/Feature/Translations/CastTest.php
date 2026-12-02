<?php

use App\Support\Translations\InvalidTranslations;
use App\Support\Translations\Translations;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Region;

it('reads translations as a value object', function () {
    $country = Country::create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);

    $name = $country->fresh()->name;

    expect($name)->toBeInstanceOf(Translations::class)
        ->and($name->toArray())->toBe(['uk' => 'Україна', 'en' => 'Ukraine']);
});

it('writes canonical json', function () {
    $country = new Country(['code' => 'UA', 'name' => ['en' => 'Ukraine', 'uk' => 'Україна']]);

    expect($country->getAttributes()['name'])->toBe('{"uk":"Україна","en":"Ukraine"}');
});

it('rejects an invalid value on assignment without querying the database', function (mixed $value) {
    $queries = 0;
    DB::listen(function () use (&$queries) {
        $queries++;
    });

    expect(fn () => Country::create(['code' => 'UA', 'name' => $value]))
        ->toThrow(InvalidTranslations::class)
        ->and($queries)->toBe(0);
})->with([
    'unknown locale' => [['uk' => 'Україна', 'de' => 'Ukraine']],
    'missing uk' => [['ru' => 'Украина']],
    'empty text' => [['uk' => '   ']],
    'not an array' => ['Україна'],
]);

it('rejects a stored value with an unknown locale on read', function () {
    $country = Country::create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);

    DB::beginTransaction();

    try {
        DB::statement('alter table fixture_countries drop constraint fixture_countries_name_translations_check');
        DB::update(
            'update fixture_countries set name = \'{"uk": "Україна", "de": "Ukraine"}\'::jsonb where id = ?',
            [$country->id],
        );

        expect(fn () => Country::findOrFail($country->id)->name)->toThrow(
            function (InvalidTranslations $exception) {
                expect($exception->reason)->toBe(InvalidTranslations::UNKNOWN_LOCALE)
                    ->and($exception->locale)->toBe('de');
            },
        );
    } finally {
        DB::rollBack();
    }
});

it('does not update when the same translations come in another key order', function () {
    $country = Country::create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']])->fresh();

    $updates = 0;
    Country::updated(function () use (&$updates) {
        $updates++;
    });

    $queries = [];
    DB::listen(function ($query) use (&$queries) {
        $queries[] = $query->sql;
    });

    $country->name = ['en' => 'Ukraine', 'uk' => 'Україна'];
    expect($country->isDirty('name'))->toBeFalse();
    $country->save();

    $country->name = Translations::from(['uk' => 'Україна', 'en' => 'Ukraine']);
    $country->save();

    expect($updates)->toBe(0)
        ->and($queries)->each->not->toStartWith('update');
});

it('updates when the translations change', function () {
    $country = Country::create(['code' => 'UA', 'name' => ['uk' => 'Україна']])->fresh();

    $country->update(['name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);

    expect($country->fresh()->name->get('en'))->toBe('Ukraine');
});

it('requires the locales listed in the cast parameters', function () {
    $country = Country::create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);

    expect(fn () => Region::create(['fixture_country_id' => $country->id, 'code' => 'KY', 'name' => ['uk' => 'Київ']]))->toThrow(
        function (InvalidTranslations $exception) {
            expect($exception->reason)->toBe(InvalidTranslations::MISSING_REQUIRED)
                ->and($exception->locale)->toBe('en');
        },
    );

    $region = Region::create(['fixture_country_id' => $country->id, 'code' => 'KY', 'name' => ['uk' => 'Київ', 'en' => 'Kyiv']]);

    expect($region->fresh()->name->get('en'))->toBe('Kyiv');
});
