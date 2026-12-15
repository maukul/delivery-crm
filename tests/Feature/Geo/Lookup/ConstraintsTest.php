<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;

/**
 * Ids of the suggestions the lookup returns.
 *
 * @param  array<string, mixed>  $query
 * @return list<int>
 */
function lookupIds(string $kind, array $query = []): array
{
    return test()->getJson(route('admin.geo.lookup.search', ['kind' => $kind, ...$query]))
        ->assertOk()
        ->json('items.*.id');
}

beforeEach(fn () => app()->setLocale('uk'));

it('narrows matches by alternative names to the given country too', function () {
    $ukraine = Country::factory()->create(['code' => 'UA']);
    $poland = Country::factory()->create(['code' => 'PL']);
    $dnipro = Settlement::factory()->for($ukraine)->create(['name' => ['uk' => 'Дніпро']]);
    $dnipro->aliases()->create(['name' => 'Днепр', 'position' => 1]);
    $dniprova = Settlement::factory()->for($poland)->create(['name' => ['uk' => 'Днепрова']]);

    expect(lookupIds('settlements', ['q' => 'днепр', 'country' => $ukraine->id]))->toBe([$dnipro->id])
        ->and(lookupIds('settlements', ['q' => 'днепр', 'country' => $poland->id]))->toBe([$dniprova->id]);
});

it('finds settlements by any part of an alternative name, after name matches', function () {
    $dnipro = Settlement::factory()->create(['name' => ['uk' => 'Дніпро']]);
    $dnipro->aliases()->create(['name' => 'Днепропетровск', 'position' => 1]);
    $petrovsk = Settlement::factory()->create(['name' => ['uk' => 'Петровське']]);

    expect(lookupIds('settlements', ['q' => 'днепроп']))->toBe([$dnipro->id])
        ->and(lookupIds('settlements', ['q' => 'петров']))->toBe([$petrovsk->id, $dnipro->id]);

    $this->withSession(['locale' => 'en']);

    expect(lookupIds('settlements', ['q' => 'днепроп']))->toBe([$dnipro->id]);
});

it('suggests the streets of the given settlement only', function () {
    $brovary = Settlement::factory()->create();
    $street = Street::factory()->for($brovary)->create(['name' => ['uk' => 'Шевченка']]);
    Street::factory()->create(['name' => ['uk' => 'Шевченка']]);

    expect(lookupIds('streets', ['q' => 'шевч', 'settlement' => $brovary->id]))->toBe([$street->id])
        ->and(lookupIds('streets', ['q' => 'шевч']))->toBe([]);
});

it('narrows districts by region and by country', function () {
    $district = District::factory()->create(['name' => ['uk' => 'Бориспільський']]);
    District::factory()->create(['name' => ['uk' => 'Бориславський']]);
    $region = Region::query()->findOrFail($district->region_id);

    expect(lookupIds('districts', ['q' => 'бори', 'region' => $region->id]))->toBe([$district->id])
        ->and(lookupIds('districts', ['q' => 'бори', 'country' => $region->country_id]))->toBe([$district->id])
        ->and(lookupIds('regions', ['q' => mb_substr($region->name->get('uk'), 0, 4), 'country' => $region->country_id]))->toBe([$region->id]);
});

it('suggests nothing when constraints disagree or point to a missing or trashed record', function () {
    $kyivRegion = Region::factory()->create(['name' => ['uk' => 'Київська']]);
    $lvivDistrict = District::factory()->create(['name' => ['uk' => 'Львівський']]);
    Settlement::factory()->inRegion($kyivRegion)->create(['name' => ['uk' => 'Бровари']]);
    $trashedRegion = Region::factory()->create();
    $trashedRegion->delete();

    expect(lookupIds('settlements', ['q' => 'бров', 'region' => $kyivRegion->id, 'district' => $lvivDistrict->id]))->toBe([])
        ->and(lookupIds('settlements', ['q' => 'бров', 'region' => $trashedRegion->id]))->toBe([])
        ->and(lookupIds('settlements', ['q' => 'бров', 'region' => 999999]))->toBe([])
        ->and(lookupIds('settlements', ['q' => 'бров', 'region' => 'abc']))->toBe([])
        ->and(lookupIds('settlements', ['q' => 'бров', 'region' => $kyivRegion->id]))->toHaveCount(1);
});

it('does not suggest records in the trash', function (string $kind, Closure $create) {
    $record = $create();
    $record->delete();

    expect(lookupIds($kind, ['q' => 'Трав', 'settlement' => $record->settlement_id ?? null]))->toBe([]);
})->with([
    'settlement' => ['settlements', fn () => Settlement::factory()->create(['name' => ['uk' => 'Травневе']])],
    'street' => ['streets', fn () => Street::factory()->create(['name' => ['uk' => 'Травнева']])],
    'country' => ['countries', fn () => Country::factory()->create(['name' => ['uk' => 'Травенія']])],
]);

it('finds a country by its exact code, among the rest of the matches', function () {
    $ukraine = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);
    $guam = Country::factory()->create(['code' => 'XA', 'name' => ['uk' => 'Гуам', 'en' => 'Guam']]);

    expect(lookupIds('countries', ['q' => 'ua']))->toBe([$ukraine->id])
        ->and(lookupIds('countries', ['q' => 'u']))->toBe([]);

    $this->withSession(['locale' => 'en']);

    expect(lookupIds('countries', ['q' => 'ua']))->toBe([$guam->id, $ukraine->id]);
});
