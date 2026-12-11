<?php

use App\Support\Admin\CodeSearch;
use Tests\Fixtures\Models\Country;

beforeEach(function () {
    Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);
    Country::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Польща', 'en' => 'Poland']]);
    Country::factory()->create(['code' => 'GB', 'name' => ['uk' => 'Велика Британія', 'en' => 'United Kingdom']]);
});

/**
 * Codes of the countries the term finds, in code order.
 *
 * @return list<string>
 */
function codesFound(string $term): array
{
    return CodeSearch::apply(Country::query(), $term)->orderBy('code')->pluck('code')->all();
}

it('finds records by name or code', function (string $locale, string $term, array $codes) {
    app()->setLocale($locale);

    expect(codesFound($term))->toBe($codes);
})->with([
    'name in the interface language' => ['uk', 'поль', ['PL']],
    'name at any position' => ['uk', 'британ', ['GB']],
    'not the name in another language' => ['uk', 'poland', []],
    'name in english' => ['en', 'king', ['GB']],
    'two letters match the whole code only' => ['uk', 'pl', ['PL']],
    'two letters, any case, trimmed' => ['uk', ' Ua ', ['UA']],
    'two letters that are no code' => ['uk', 'ук', []],
    'one letter does not filter' => ['uk', 'u', ['GB', 'PL', 'UA']],
    'empty does not filter' => ['uk', '  ', ['GB', 'PL', 'UA']],
]);

it('searches percent and underscore literally', function () {
    expect(codesFound('ук%'))->toBe([])
        ->and(codesFound('_a_'))->toBe([]);
});

it('keeps other conditions of the query', function () {
    $query = Country::query()->where('code', 'UA');

    expect(CodeSearch::apply($query, 'pl')->pluck('code')->all())->toBe([]);
});
