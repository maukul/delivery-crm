<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Run a statement in a savepoint and return its SQLSTATE, or null on success.
 */
function sqlStateOf(Closure $statement): ?string
{
    try {
        DB::transaction($statement);
    } catch (QueryException $exception) {
        return (string) $exception->getCode();
    }

    return null;
}

function insertCountry(string $name, string $code = 'UA'): int
{
    return DB::table('fixture_countries')->insertGetId([
        'code' => $code,
        'name' => DB::raw(DB::getPdo()->quote($name).'::jsonb'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('rejects an invalid translations value written directly', function (string $name) {
    expect(sqlStateOf(fn () => insertCountry($name)))->toBe('23514');
})->with([
    'unknown locale' => '{"uk": "Київ", "de": "Kiew"}',
    'missing uk' => '{"ru": "Киев"}',
    'empty text' => '{"uk": ""}',
    'spaces only' => '{"uk": "   "}',
    'tab only' => '{"uk": "\t"}',
    'vertical tab and form feed only' => '{"uk": "\u000b\f"}',
    'null text' => '{"uk": "Київ", "en": null}',
    'nested object' => '{"uk": {"x": "Київ"}}',
    'number text' => '{"uk": 42}',
    'array' => '["Київ"]',
    'number' => '42',
    'string' => '"Київ"',
    'empty object' => '{}',
]);

it('accepts a valid translations value written directly', function (string $name) {
    expect(sqlStateOf(fn () => insertCountry($name)))->toBeNull();
})->with([
    'uk only' => '{"uk": "Київ"}',
    'uk and en' => '{"uk": "Київ", "en": "Kyiv"}',
    'all locales' => '{"uk": "Київ", "ru": "Киев", "en": "Kyiv"}',
    'single letter v' => '{"uk": "v"}',
]);

it('rejects adding an unknown locale to a stored value', function () {
    $id = insertCountry('{"uk": "Київ"}');

    $state = sqlStateOf(fn () => DB::update(
        'update fixture_countries set name = name || \'{"de": "Kiew"}\'::jsonb where id = ?',
        [$id],
    ));

    expect($state)->toBe('23514');
});

it('requires every locale the column marks as required', function () {
    $countryId = insertCountry('{"uk": "Україна"}');

    $insertRegion = fn (string $name) => fn () => DB::table('fixture_regions')->insert([
        'fixture_country_id' => $countryId,
        'code' => fake()->unique()->bothify('??-###'),
        'name' => DB::raw(DB::getPdo()->quote($name).'::jsonb'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(sqlStateOf($insertRegion('{"uk": "Київ"}')))->toBe('23514')
        ->and(sqlStateOf($insertRegion('{"uk": "Київ", "en": "Kyiv"}')))->toBeNull();
});
