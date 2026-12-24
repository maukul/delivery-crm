<?php

use App\Support\Geo\Lookup;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

/**
 * Fill geography with 250 countries, 30 regions, 1 500 districts, 30 000
 * settlements (3 alternative names and 2 postal codes each) and a million
 * streets, translated into every language. The first country holds it all.
 *
 * Two of three settlements have a «Шевченка» street, so a popular name
 * matches about 20 000 streets.
 */
function seedLargeGeography(): void
{
    $names = fn (string $uk, string $ru, string $en): string => "jsonb_build_object('uk', {$uk}, 'ru', {$ru}, 'en', {$en})";

    DB::statement("insert into countries (code, name, created_at, updated_at)
        select chr(65 + (i - 1) / 26) || chr(65 + (i - 1) % 26), {$names("'Країна ' || i", "'Страна ' || i", "'Country ' || i")}, now(), now()
        from generate_series(1, 250) as i");
    $country = DB::table('countries')->min('id');

    DB::statement("insert into regions (country_id, name, created_at, updated_at)
        select {$country}, {$names("'Область ' || i", "'Область ' || i", "'Region ' || i")}, now(), now()
        from generate_series(1, 30) as i");
    $region = DB::table('regions')->min('id');

    DB::statement("insert into districts (region_id, name, created_at, updated_at)
        select {$region} + i % 30, {$names("'Район ' || i", "'Район ' || i", "'District ' || i")}, now(), now()
        from generate_series(0, 1499) as i");
    $district = DB::table('districts')->min('id');

    DB::statement("insert into settlements (country_id, region_id, district_id, name, created_at, updated_at)
        select {$country}, {$region} + i % 30, {$district} + i % 1500,
            {$names(
        "case when i % 200 = 0 then 'Іванівка ' else 'Село ' end || md5(i::text)",
        "case when i % 200 = 0 then 'Ивановка ' else 'Деревня ' end || md5(i::text)",
        "case when i % 200 = 0 then 'Ivanivka ' else 'Village ' end || md5(i::text)",
    )}, now(), now()
        from generate_series(0, 29999) as i");
    $settlement = DB::table('settlements')->min('id');

    DB::statement("insert into settlement_aliases (settlement_id, name, position, created_at, updated_at)
        select {$settlement} + i, case when (i + n) % 300 = 0 then 'Стара Іванівка ' else 'Колишня ' end || md5(i || '-' || n), n, now(), now()
        from generate_series(0, 29999) as i, generate_series(1, 3) as n");

    DB::statement("insert into settlement_postal_codes (settlement_id, code, is_primary, position, created_at, updated_at)
        select {$settlement} + i, lpad(((i / 3 * 2 + n))::text, 5, '0'), n = 1, n, now(), now()
        from generate_series(0, 29999) as i, generate_series(1, 2) as n");

    // Rows checked at commit would block the changes of indexes below.
    DB::statement('set constraints all immediate');

    withoutStreetIndexes(fn () => DB::statement("insert into streets (settlement_id, name, created_at, updated_at)
        select {$settlement} + i / 34, {$names(
        "case when i % 34 = 0 and i / 34 % 3 > 0 then 'Шевченка' else 'Вулична ' || md5(i::text) end",
        "case when i % 34 = 0 and i / 34 % 3 > 0 then 'Шевченко' else 'Уличная ' || md5(i::text) end",
        "case when i % 34 = 0 and i / 34 % 3 > 0 then 'Shevchenka' else 'Street ' || md5(i::text) end",
    )}, now(), now()
        from generate_series(0, 999999) as i"));

    foreach (['countries', 'regions', 'districts', 'settlements', 'settlement_aliases', 'settlement_postal_codes', 'streets'] as $table) {
        DB::statement("analyze {$table}");
    }
}

/**
 * Load streets with their indexes dropped and build the same indexes after,
 * several times faster than updating them row by row.
 */
function withoutStreetIndexes(Closure $load): void
{
    $indexes = DB::table('pg_indexes')
        ->where('schemaname', DB::raw('current_schema()'))
        ->where('tablename', 'streets')
        ->where('indexname', '<>', 'streets_pkey')
        ->pluck('indexdef', 'indexname');

    foreach ($indexes->keys() as $name) {
        DB::statement("drop index \"{$name}\"");
    }

    $load();

    DB::statement("set local maintenance_work_mem = '256MB'");

    foreach ($indexes as $definition) {
        DB::statement($definition);
    }
}

/**
 * Run the action and time every query it sent on the database side with
 * EXPLAIN ANALYZE, in milliseconds.
 *
 * @return list<array{sql: string, ms: float}>
 */
function databaseTimes(Closure $action): array
{
    $queries = [];
    $recording = true;

    DB::listen(function (QueryExecuted $query) use (&$queries, &$recording): void {
        if ($recording) {
            $queries[] = $query;
        }
    });

    $action();
    $recording = false;

    return array_map(function (QueryExecuted $query): array {
        $row = DB::selectOne('explain (analyze, format json) '.$query->sql, $query->bindings);

        return ['sql' => $query->sql, 'ms' => json_decode($row->{'QUERY PLAN'}, true)[0]['Execution Time']];
    }, $queries);
}

it('answers lookups and lists of a million streets within 200 ms per query', function () {
    seedLargeGeography();

    $country = DB::table('countries')->min('id');
    $settlement = DB::table('settlements')->min('id') + 1;
    $terms = [
        'uk' => ['settlement' => 'іван', 'short' => 'се', 'street' => 'шевч'],
        'ru' => ['settlement' => 'иван', 'short' => 'де', 'street' => 'шевч'],
        'en' => ['settlement' => 'ivan', 'short' => 'vi', 'street' => 'shev'],
    ];
    $slow = [];

    foreach ($terms as $locale => $term) {
        app()->setLocale($locale);
        $page = fn (string $address, string $search): Closure => function () use ($address, $search, $locale): void {
            $this->withSession(['locale' => $locale])
                ->get("/admin/geo/{$address}?".http_build_query(['search' => $search, 'sort' => 'name']))
                ->assertOk()
                ->assertInertia(fn ($page) => $page->has('items.data.0'));
        };

        $actions = [
            'settlement lookup in a country' => fn () => expect(Lookup::search('settlements', $term['settlement'], ['country' => $country])['items'])->not->toBeEmpty(),
            'settlement lookup by two letters of most names' => fn () => expect(Lookup::search('settlements', $term['short'], ['country' => $country])['items'])->not->toBeEmpty(),
            'street lookup in a settlement' => fn () => expect(Lookup::search('streets', $term['street'], ['settlement' => $settlement])['items'])->not->toBeEmpty(),
            'settlement list' => $page('settlements', $term['settlement']),
            'street list' => $page('streets', $term['street']),
            'postal code lookup' => fn () => expect(Lookup::postalCodes('00101')['items'])->not->toBeEmpty(),
        ];

        foreach ($actions as $name => $action) {
            $times = databaseTimes($action);
            expect($times)->not->toBeEmpty();

            foreach ($times as ['sql' => $sql, 'ms' => $ms]) {
                if ($ms > 200.0) {
                    $slow[] = sprintf('%s in %s: %.0f ms, %s', $name, $locale, $ms, $sql);
                }
            }
        }
    }

    expect($slow)->toBe([]);
})->group('performance');
