<?php

use App\Support\Translations\TranslationSearch;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Models\Country;

/**
 * Time a query on the database side with EXPLAIN ANALYZE, in milliseconds.
 */
function executionTime(Builder $query): float
{
    $row = DB::selectOne('explain (analyze, format json) '.$query->toSql(), $query->getBindings());

    return json_decode($row->{'QUERY PLAN'}, true)[0]['Execution Time'];
}

beforeEach(function () {
    // A million rows cannot have unique two-letter codes; only names matter here.
    DB::statement('drop index fixture_countries_code_active_unique');

    DB::statement(<<<'SQL'
        insert into fixture_countries (code, name, created_at, updated_at)
        select 'UA',
            jsonb_strip_nulls(jsonb_build_object(
                'uk', case when i % 1000 = 0 then 'Кирилівка ' else 'Село ' end || md5(i::text),
                'ru', case when i % 2 = 0 then 'Деревня ' || md5(i::text) end,
                'en', case when i % 3 = 0 then 'Village ' || md5(i::text) end
            )),
            now(), now()
        from generate_series(1, 1000000) as i
        SQL);

    DB::statement('analyze fixture_countries');
});

it('searches, counts and sorts a million translated records within 200 ms', function (string $locale) {
    app()->setLocale($locale);

    $queries = [
        'search' => Country::query()->whereTranslationContains('name', 'кир')->orderByTranslation('name')->limit(25),
        'other locale counts' => TranslationSearch::otherLocaleCountsQuery(Country::query(), 'name', 'кир'),
        'sort' => Country::query()->orderByTranslation('name')->limit(25),
    ];

    foreach ($queries as $name => $query) {
        expect(executionTime($query))->toBeLessThanOrEqual(200.0, "{$name} in {$locale}");
    }
})->with(['uk', 'en'])->group('performance');
