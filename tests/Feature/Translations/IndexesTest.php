<?php

use App\Support\Translations\TranslationsColumn;
use Illuminate\Support\Facades\DB;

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
