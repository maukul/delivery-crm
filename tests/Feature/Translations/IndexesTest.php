<?php

use App\Support\Translations\TranslationsColumn;
use App\Support\Translations\TranslationSearch;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Models\Country;

it('indexes a searchable translations column for every locale', function () {
    $indexes = collect(DB::select(
        'select indexname, indexdef from pg_indexes where tablename = ?',
        ['fixture_countries'],
    ))->pluck('indexdef', 'indexname');

    foreach (config('app.locales') as $locale) {
        expect($indexes)->toHaveKey("fixture_countries_name_{$locale}_sort")
            ->and($indexes)->toHaveKey("fixture_countries_name_{$locale}_trgm")
            ->and($indexes["fixture_countries_name_{$locale}_trgm"])->toContain('gin_trgm_ops');
    }
});

it('names translation indexes after the table, column and locale', function () {
    expect(TranslationsColumn::indexName('fixture_countries', 'name', 'uk', 'sort'))
        ->toBe('fixture_countries_name_uk_sort');
});

it('shortens index names longer than the database allows', function () {
    $table = str_repeat('long_table_name_', 5);

    $sort = TranslationsColumn::indexName($table, 'name', 'uk', 'sort');
    $trgm = TranslationsColumn::indexName($table, 'name', 'uk', 'trgm');

    expect(strlen($sort))->toBe(63)
        ->and($sort)->toMatch('/_[0-9a-f]{8}$/')
        ->and($sort)->toStartWith(substr($table, 0, 40))
        ->and(TranslationsColumn::indexName($table, 'name', 'uk', 'sort'))->toBe($sort)
        ->and($trgm)->not->toBe($sort);
});

/**
 * Drop the unique code index for the current test: its `deleted_at IS NULL`
 * predicate matches every active-record query, and on a near-empty table the
 * planner would pick it over the translation indexes under test.
 */
function dropCodeIndex(): void
{
    DB::statement('drop index fixture_countries_code_active_unique');
}

/**
 * Explain a query with sequential scans discouraged and return the plan.
 */
function explainPlan(Builder $query): string
{
    dropCodeIndex();
    DB::statement('set local enable_seqscan = off');

    return collect(DB::select('explain '.$query->toSql(), $query->getBindings()))
        ->pluck('QUERY PLAN')
        ->implode("\n");
}

it('searches through the trigram index of the interface language', function (string $locale) {
    app()->setLocale($locale);

    $plan = explainPlan(Country::query()->whereTranslationContains('name', 'кир'));

    expect($plan)->toContain("fixture_countries_name_{$locale}_trgm");
})->with(['uk', 'ru', 'en']);

it('sorts through the sort index of the interface language', function (string $locale) {
    app()->setLocale($locale);

    $plan = explainPlan(Country::query()->orderByTranslation('name')->limit(25));

    expect($plan)->toContain("fixture_countries_name_{$locale}_sort");
})->with(['uk', 'ru', 'en']);

it('counts other locales through the trigram indexes', function () {
    app()->setLocale('uk');

    $plan = explainPlan(TranslationSearch::otherLocaleCountsQuery(
        Country::query(), 'name', 'кир',
    ));

    foreach (config('app.locales') as $locale) {
        expect($plan)->toContain("fixture_countries_name_{$locale}_trgm");
    }
});

it('indexes the names of the dictionaries for every locale', function (string $table) {
    $indexes = collect(DB::select('select indexname from pg_indexes where tablename = ?', [$table]))->pluck('indexname');

    foreach (config('app.locales') as $locale) {
        expect($indexes)->toContain("{$table}_name_{$locale}_sort", "{$table}_name_{$locale}_trgm");
    }
})->with(['currencies', 'services', 'delivery_types', 'cargo_types']);
