<?php

use App\Support\Admin\CodeSearch;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Region;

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

it('matches longer codes at any position from three characters', function () {
    app()->setLocale('uk');
    $city = Region::factory()->for(Country::query()->firstWhere('code', 'UA'))->create(['code' => 'express-city', 'name' => ['uk' => 'Київ', 'en' => 'Kyiv']]);
    $kyiv = Region::factory()->for(Country::query()->firstWhere('code', 'UA'))->create(['code' => 'standard', 'name' => ['uk' => 'Київщина', 'en' => 'Kyiv Oblast']]);
    Region::factory()->for(Country::query()->firstWhere('code', 'UA'))->create(['code' => 'freight', 'name' => ['uk' => 'Львів', 'en' => 'Lviv']]);

    $found = fn (string $term): array => CodeSearch::apply(Region::query(), $term)->orderBy('id')->pluck('id')->all();

    expect($found('City'))->toBe([$city->id])
        ->and($found('xpress-c'))->toBe([$city->id])
        ->and($found('київ'))->toBe([$city->id, $kyiv->id])
        ->and($found('ндар'))->toBe([]);
});

it('joins matches by name and by code', function () {
    app()->setLocale('uk');
    $byCode = Region::factory()->for(Country::query()->firstWhere('code', 'UA'))->create(['code' => 'kyi-01', 'name' => ['uk' => 'Одеса', 'en' => 'Odesa']]);
    $byName = Region::factory()->for(Country::query()->firstWhere('code', 'UA'))->create(['code' => 'zz-02', 'name' => ['uk' => 'Kyiv-місто', 'en' => 'Kyiv']]);
    Region::factory()->for(Country::query()->firstWhere('code', 'UA'))->create(['code' => 'zz-03', 'name' => ['uk' => 'Дніпро', 'en' => 'Dnipro']]);

    expect(CodeSearch::apply(Region::query(), 'kyi')->orderBy('id')->pluck('id')->all())
        ->toBe([$byCode->id, $byName->id]);
});
