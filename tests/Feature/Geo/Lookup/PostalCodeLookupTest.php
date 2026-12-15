<?php

use App\Models\Geo\Country;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;

beforeEach(fn () => app()->setLocale('uk'));

/**
 * «Бровари» with 07400 (primary) and 07401, «Требухів» with 07400, both in Ukraine.
 *
 * @return array{ukraine: Country, brovary: Settlement, trebukhiv: Settlement}
 */
function postalCodePlaces(): array
{
    $ukraine = Country::factory()->create(['code' => 'UA']);
    $region = Region::factory()->for($ukraine)->create(['name' => ['uk' => 'Київська']]);
    $trebukhiv = Settlement::factory()->inRegion($region)->withPostalCodes(['07400'])->create(['name' => ['uk' => 'Требухів']]);
    $brovary = Settlement::factory()->inRegion($region)->withPostalCodes(['07400', '07401'])->create(['name' => ['uk' => 'Бровари']]);

    return compact('ukraine', 'brovary', 'trebukhiv');
}

/**
 * @param  array<string, mixed>  $query
 */
function postalCodeLookup(array $query): array
{
    return test()->getJson(route('admin.geo.lookup.postal-codes', $query))->assertOk()->json();
}

it('finds each active settlement with the code once, by name', function () {
    $places = postalCodePlaces();

    expect(postalCodeLookup(['code' => ' 07400 ']))->toBe([
        'items' => [
            ['id' => $places['brovary']->id, 'label' => 'Бровари (Київська)'],
            ['id' => $places['trebukhiv']->id, 'label' => 'Требухів (Київська)'],
        ],
        'hasMore' => false,
    ]);

    $places['trebukhiv']->delete();

    expect(postalCodeLookup(['code' => '07400'])['items'])->toHaveCount(1);
});

it('finds nothing for an empty or malformed code', function (string $code) {
    postalCodePlaces();

    expect(postalCodeLookup(['code' => $code]))->toBe(['items' => [], 'hasMore' => false]);
})->with(['', '0740', '-950', '1']);

it('narrows the search to the country', function () {
    $places = postalCodePlaces();
    $poland = Country::factory()->create(['code' => 'PL']);

    expect(postalCodeLookup(['code' => '07400', 'country' => $places['ukraine']->id])['items'])->toHaveCount(2)
        ->and(postalCodeLookup(['code' => '07400', 'country' => $poland->id])['items'])->toBe([])
        ->and(postalCodeLookup(['code' => '07400', 'country' => 999999])['items'])->toBe([]);
});

it('finds a code with a space, written in lower case', function () {
    $london = Settlement::factory()->withPostalCodes(['SW1A 1AA'])->create(['name' => ['uk' => 'Лондон']]);

    expect(postalCodeLookup(['code' => 'sw1a 1aa'])['items'])->toBe([['id' => $london->id, 'label' => $london->label()]]);
});

it('gives the primary postal code of a settlement, or nothing', function () {
    $places = postalCodePlaces();
    $withoutCodes = Settlement::factory()->create();

    $this->getJson(route('admin.geo.lookup.primary-postal-code', $places['brovary']))->assertOk()->assertExactJson(['code' => '07400']);
    $this->getJson(route('admin.geo.lookup.primary-postal-code', $withoutCodes))->assertOk()->assertExactJson(['code' => null]);

    $withoutCodes->delete();

    $this->getJson(route('admin.geo.lookup.primary-postal-code', $withoutCodes))->assertNotFound();
});
