<?php

use App\Support\Translations\TranslationSearch;
use Tests\Fixtures\Models\Country;

/**
 * Records A, B and C from the search examples in the specification.
 */
function seedSearchExamples(): void
{
    Country::factory()->create(['name' => ['uk' => 'Кирилівка', 'en' => 'Kyrylivka']]);
    Country::factory()->create(['name' => ['uk' => 'Кириківка', 'ru' => 'Кириковка']]);
    Country::factory()->create(['name' => ['uk' => 'Кирилів']]);
}

/**
 * @return list<string>
 */
function searchNames(string $term, string $locale): array
{
    app()->setLocale($locale);

    return Country::query()
        ->whereTranslationContains('name', $term)
        ->orderBy('id')
        ->get()
        ->map(fn (Country $country) => $country->name->get('uk'))
        ->all();
}

it('finds records by text in the interface language', function (string $locale, string $term, array $expected) {
    seedSearchExamples();

    expect(searchNames($term, $locale))->toBe($expected);
})->with([
    'latin in en' => ['en', 'kyr', ['Кирилівка']],
    'any case and position in uk' => ['uk', 'ЛІВКА', ['Кирилівка']],
    'cyrillic in en' => ['en', 'кир', []],
    'cyrillic in uk' => ['uk', 'кир', ['Кирилівка', 'Кириківка', 'Кирилів']],
    'short query' => ['uk', 'ки', ['Кирилівка', 'Кириківка', 'Кирилів']],
    'short query after trimming' => ['uk', '  ки  ', ['Кирилівка', 'Кириківка', 'Кирилів']],
]);

it('counts matches in other locales', function (string $locale, string $term, array $counts) {
    seedSearchExamples();
    app()->setLocale($locale);

    expect(TranslationSearch::otherLocaleCounts(Country::query(), 'name', $term))->toBe($counts);
})->with([
    'cyrillic in en' => ['en', 'кир', ['uk' => 3, 'ru' => 1]],
    'cyrillic in uk' => ['uk', 'кир', ['ru' => 0, 'en' => 0]],
    'short query' => ['uk', 'ки', []],
]);

it('counts only records of the base query', function () {
    seedSearchExamples();
    app()->setLocale('en');

    $base = Country::query()->where('name->uk', '!=', 'Кирилів');

    expect(TranslationSearch::otherLocaleCounts($base, 'name', 'кир'))->toBe(['uk' => 2, 'ru' => 1]);
});

it('searches percent and underscore literally', function () {
    Country::factory()->create(['name' => ['uk' => 'Знижка 50%']]);
    Country::factory()->create(['name' => ['uk' => 'Знижка 500']]);
    Country::factory()->create(['name' => ['uk' => 'a_b_c']]);
    Country::factory()->create(['name' => ['uk' => 'axbxc']]);

    expect(searchNames('50%', 'uk'))->toBe(['Знижка 50%'])
        ->and(searchNames('a_b', 'uk'))->toBe(['a_b_c'])
        ->and(searchNames('%%%', 'uk'))->toBe([]);
});

it('sorts by the interface language with ukrainian collation', function () {
    foreach (['Ірина', 'Єва', 'Ґава', 'Ганна', 'Ерік', 'Иван'] as $name) {
        Country::factory()->create(['name' => ['uk' => $name]]);
    }

    $names = Country::query()->orderByTranslation('name')->get()
        ->map(fn (Country $country) => $country->name->get())
        ->all();

    expect($names)->toBe(['Ганна', 'Ґава', 'Ерік', 'Єва', 'Иван', 'Ірина']);
});

it('sorts by the interface language with a uk fallback', function () {
    $alpha = Country::factory()->create(['name' => ['uk' => 'Бета', 'en' => 'Alpha']]);
    $beta = Country::factory()->create(['name' => ['uk' => 'Альфа', 'en' => 'Beta']]);
    $gamma = Country::factory()->create(['name' => ['uk' => 'Гамма', 'en' => 'Gamma']]);

    app()->setLocale('en');
    expect(Country::query()->orderByTranslation('name')->pluck('id')->all())
        ->toBe([$alpha->id, $beta->id, $gamma->id])
        ->and(Country::query()->orderByTranslation('name', 'desc')->pluck('id')->all())
        ->toBe([$gamma->id, $beta->id, $alpha->id]);

    app()->setLocale('ru');
    expect(Country::query()->orderByTranslation('name')->pluck('id')->all())
        ->toBe([$beta->id, $alpha->id, $gamma->id]);
});

it('rejects a column name that is not a plain identifier', function (Closure $query) {
    expect($query)->toThrow(InvalidArgumentException::class);
})->with([
    'search' => fn () => Country::query()->whereTranslationContains("name->>'uk')) or true --", 'кир')->get(),
    'sort' => fn () => Country::query()->orderByTranslation('name; drop table fixture_countries')->get(),
    'counts' => fn () => TranslationSearch::otherLocaleCounts(Country::query(), 'name)', 'кир'),
]);

it('counts other locales regardless of the page of the base query', function () {
    seedSearchExamples();
    app()->setLocale('en');

    $base = Country::query()->orderBy('id')->forPage(2, 1);

    expect(TranslationSearch::otherLocaleCounts($base, 'name', 'кир'))->toBe(['uk' => 3, 'ru' => 1]);
});

it('filters by a shorter term when the caller lowers the threshold', function (string $term, int $minLength, int $expected) {
    seedSearchExamples();
    Country::factory()->create(['name' => ['uk' => 'Львів']]);

    $query = TranslationSearch::whereContains(Country::query(), 'name', $term, 'uk', minLength: $minLength);

    expect($query->count())->toBe($expected);
})->with([
    'two letters with threshold 2' => ['ки', 2, 3],
    'one letter with threshold 2' => ['к', 2, 4],
    'two letters with the default threshold' => ['ки', TranslationSearch::MIN_TERM_LENGTH, 4],
]);

it('builds the like pattern of a search term', function (string $term, ?string $pattern) {
    expect(TranslationSearch::likePattern($term))->toBe($pattern);
})->with([
    'too short' => ['ки', null],
    'short after trimming' => ["  ки\t", null],
    'lower case, any position' => ['  Київ ', '%київ%'],
    'wildcards escaped' => ['50%_\\', '%50\\%\\_\\\\%'],
]);
