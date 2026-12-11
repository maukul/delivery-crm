<?php

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Insert a row with raw SQL, as an import would, inside a savepoint so a
 * rejected row does not break the test transaction.
 *
 * @param  array<string, mixed>  $values
 */
function insertGeoRow(string $table, array $values): int
{
    return DB::transaction(function () use ($table, $values): int {
        $now = now();

        return (int) DB::table($table)->insertGetId([...$values, 'created_at' => $now, 'updated_at' => $now]);
    });
}

function geoName(string $uk): string
{
    return json_encode(['uk' => $uk], JSON_UNESCAPED_UNICODE);
}

it('accepts only two capital Latin letters as a country code', function (string $code, bool $accepted) {
    $insert = fn () => insertGeoRow('countries', ['code' => $code, 'name' => geoName('Країна')]);

    $accepted ? expect($insert())->toBeInt() : expect($insert)->toThrow(QueryException::class);
})->with([
    'capitals' => ['UA', true],
    'lower case' => ['ua', false],
    'cyrillic' => ['УА', false],
    'digits' => ['U1', false],
]);

it('keeps region names unique within a country without case among active records', function () {
    $ukraine = insertGeoRow('countries', ['code' => 'UA', 'name' => geoName('Україна')]);
    $poland = insertGeoRow('countries', ['code' => 'PL', 'name' => geoName('Польща')]);
    $kyiv = insertGeoRow('regions', ['country_id' => $ukraine, 'name' => geoName('Київська')]);

    expect(fn () => insertGeoRow('regions', ['country_id' => $ukraine, 'name' => geoName('КИЇВСЬКА')]))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(insertGeoRow('regions', ['country_id' => $poland, 'name' => geoName('Київська')]))->toBeInt();

    DB::table('regions')->where('id', $kyiv)->update(['deleted_at' => now()]);

    expect(insertGeoRow('regions', ['country_id' => $ukraine, 'name' => geoName('Київська')]))->toBeInt();
});

it('keeps district names unique within a region', function () {
    $ukraine = insertGeoRow('countries', ['code' => 'UA', 'name' => geoName('Україна')]);
    $kyiv = insertGeoRow('regions', ['country_id' => $ukraine, 'name' => geoName('Київська')]);
    $chernihiv = insertGeoRow('regions', ['country_id' => $ukraine, 'name' => geoName('Чернігівська')]);
    insertGeoRow('districts', ['region_id' => $kyiv, 'name' => geoName('Броварський')]);

    expect(fn () => insertGeoRow('districts', ['region_id' => $kyiv, 'name' => geoName('броварський')]))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(insertGeoRow('districts', ['region_id' => $chernihiv, 'name' => geoName('Броварський')]))->toBeInt();
});
