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

/**
 * Ukraine with Kyiv region and Brovary district, and Poland with
 * Masovian region.
 *
 * @return array{ukraine: int, poland: int, kyiv: int, masovian: int, brovary: int}
 */
function geoHierarchy(): array
{
    $ukraine = insertGeoRow('countries', ['code' => 'UA', 'name' => geoName('Україна')]);
    $poland = insertGeoRow('countries', ['code' => 'PL', 'name' => geoName('Польща')]);
    $kyiv = insertGeoRow('regions', ['country_id' => $ukraine, 'name' => geoName('Київська')]);
    $masovian = insertGeoRow('regions', ['country_id' => $poland, 'name' => geoName('Мазовецьке')]);
    $brovary = insertGeoRow('districts', ['region_id' => $kyiv, 'name' => geoName('Броварський')]);

    return compact('ukraine', 'poland', 'kyiv', 'masovian', 'brovary');
}

it('rejects a settlement whose region or district belongs elsewhere when the transaction commits', function (array $place) {
    $geo = geoHierarchy();

    // The test transaction never commits, so the deferred keys are checked
    // the way a commit checks them.
    $insert = fn () => DB::transaction(function () use ($geo, $place): void {
        insertGeoRow('settlements', ['name' => geoName('Бровари'), ...array_map(fn (string $key) => $geo[$key], $place)]);
        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
    });

    try {
        expect($insert)->toThrow(QueryException::class, '23503');
    } finally {
        DB::statement('SET CONSTRAINTS ALL DEFERRED');
    }
})->with([
    'region of another country' => [['country_id' => 'ukraine', 'region_id' => 'masovian']],
    'district of another region' => [['country_id' => 'poland', 'region_id' => 'masovian', 'district_id' => 'brovary']],
]);

it('rejects a district without a region', function () {
    $geo = geoHierarchy();

    expect(fn () => insertGeoRow('settlements', ['name' => geoName('Бровари'), 'country_id' => $geo['ukraine'], 'district_id' => $geo['brovary']]))
        ->toThrow(QueryException::class, 'settlements_district_needs_region_check');
});

it('keeps settlement names unique at their own level', function (array $first, array $second, bool $duplicate) {
    $geo = geoHierarchy();
    $place = fn (array $level) => array_map(fn (string $key) => $geo[$key], $level);
    insertGeoRow('settlements', ['name' => geoName('Бровари'), ...$place($first)]);
    $insert = fn () => insertGeoRow('settlements', ['name' => geoName('БРОВАРИ'), ...$place($second)]);

    $duplicate ? expect($insert)->toThrow(UniqueConstraintViolationException::class) : expect($insert())->toBeInt();
})->with([
    'same district' => [['country_id' => 'ukraine', 'region_id' => 'kyiv', 'district_id' => 'brovary'], ['country_id' => 'ukraine', 'region_id' => 'kyiv', 'district_id' => 'brovary'], true],
    'same region outside districts' => [['country_id' => 'ukraine', 'region_id' => 'kyiv'], ['country_id' => 'ukraine', 'region_id' => 'kyiv'], true],
    'same country outside regions' => [['country_id' => 'ukraine'], ['country_id' => 'ukraine'], true],
    'other country' => [['country_id' => 'ukraine'], ['country_id' => 'poland'], false],
]);

it('keeps alternative names unique within a settlement without case', function () {
    $geo = geoHierarchy();
    $settlement = insertGeoRow('settlements', ['name' => geoName('Дніпро'), 'country_id' => $geo['ukraine']]);
    insertGeoRow('settlement_aliases', ['settlement_id' => $settlement, 'name' => 'Днепр', 'position' => 1]);

    expect(fn () => insertGeoRow('settlement_aliases', ['settlement_id' => $settlement, 'name' => 'ДНЕПР', 'position' => 2]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('keeps one primary postal code per settlement and checks the format', function () {
    $geo = geoHierarchy();
    $settlement = insertGeoRow('settlements', ['name' => geoName('Бровари'), 'country_id' => $geo['ukraine']]);
    insertGeoRow('settlement_postal_codes', ['settlement_id' => $settlement, 'code' => '07400', 'is_primary' => true, 'position' => 1]);

    expect(fn () => insertGeoRow('settlement_postal_codes', ['settlement_id' => $settlement, 'code' => '07401', 'is_primary' => true, 'position' => 2]))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => insertGeoRow('settlement_postal_codes', ['settlement_id' => $settlement, 'code' => '07400', 'is_primary' => false, 'position' => 2]))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => insertGeoRow('settlement_postal_codes', ['settlement_id' => $settlement, 'code' => '-950', 'is_primary' => false, 'position' => 2]))
        ->toThrow(QueryException::class, 'settlement_postal_codes_code_format_check')
        ->and(insertGeoRow('settlement_postal_codes', ['settlement_id' => $settlement, 'code' => '07401', 'is_primary' => false, 'position' => 2]))->toBeInt();
});

it('keeps street type names and short names unique without case', function () {
    insertGeoRow('street_types', ['name' => geoName('вулиця'), 'short_name' => geoName('вул.')]);

    expect(fn () => insertGeoRow('street_types', ['name' => geoName('Вулиця'), 'short_name' => geoName('в.')]))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => insertGeoRow('street_types', ['name' => geoName('вуличка'), 'short_name' => geoName('Вул.')]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('keeps streets unique in a settlement with and without a type', function () {
    $geo = geoHierarchy();
    $brovary = insertGeoRow('settlements', ['name' => geoName('Бровари'), 'country_id' => $geo['ukraine']]);
    $kyiv = insertGeoRow('settlements', ['name' => geoName('Київ'), 'country_id' => $geo['ukraine']]);
    $street = insertGeoRow('street_types', ['name' => geoName('вулиця'), 'short_name' => geoName('вул.')]);
    $avenue = insertGeoRow('street_types', ['name' => geoName('проспект'), 'short_name' => geoName('просп.')]);
    insertGeoRow('streets', ['settlement_id' => $brovary, 'street_type_id' => $street, 'name' => geoName('Шевченка')]);
    insertGeoRow('streets', ['settlement_id' => $brovary, 'name' => geoName('Майдан')]);

    expect(fn () => insertGeoRow('streets', ['settlement_id' => $brovary, 'street_type_id' => $street, 'name' => geoName('шевченка')]))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => insertGeoRow('streets', ['settlement_id' => $brovary, 'name' => geoName('Майдан')]))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(insertGeoRow('streets', ['settlement_id' => $brovary, 'street_type_id' => $avenue, 'name' => geoName('Шевченка')]))->toBeInt()
        ->and(insertGeoRow('streets', ['settlement_id' => $kyiv, 'street_type_id' => $street, 'name' => geoName('Шевченка')]))->toBeInt();
});
