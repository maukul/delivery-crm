<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;

/**
 * Ukraine with Kyiv region and Boryspil district, all named in uk and en.
 *
 * @return array{country: Country, region: Region, district: District}
 */
function labelPlaces(): array
{
    $country = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);
    $region = Region::factory()->for($country)->create(['name' => ['uk' => 'Київська', 'en' => 'Kyiv']]);
    $district = District::factory()->for($region)->create(['name' => ['uk' => 'Бориспільський', 'en' => 'Boryspil']]);

    return compact('country', 'region', 'district');
}

beforeEach(fn () => app()->setLocale('uk'));

it('labels records as in the display example', function () {
    $places = labelPlaces();
    $city = ['uk' => 'м.', 'en' => 'c.'];
    $street = StreetType::factory()->create(['name' => ['uk' => 'вулиця'], 'short_name' => ['uk' => 'вул.']]);

    expect(Settlement::factory()->inRegion($places['region'])->create(['name' => ['uk' => 'Бровари'], 'kind_short' => $city])->label())
        ->toBe('м. Бровари (Київська)')
        ->and(Settlement::factory()->inDistrict($places['district'])->create(['name' => ['uk' => 'Гора'], 'kind_short' => ['uk' => 'с.']])->label())
        ->toBe('с. Гора (Бориспільський, Київська)')
        ->and(Settlement::factory()->for($places['country'])->create(['name' => ['uk' => 'Київ']])->label())
        ->toBe('Київ (Україна)')
        ->and(Street::factory()->for($street)->create(['name' => ['uk' => 'Хрещатик']])->label())->toBe('вул. Хрещатик')
        ->and(Street::factory()->withoutType()->create(['name' => ['uk' => 'Майдан']])->label())->toBe('Майдан')
        ->and($places['country']->label())->toBe('Україна (UA)')
        ->and($places['district']->label())->toBe('Бориспільський (Київська)')
        ->and($places['region']->label())->toBe('Київська')
        ->and($street->label())->toBe('вулиця (вул.)');
});

it('labels in English where a translation exists', function () {
    $places = labelPlaces();
    $settlement = Settlement::factory()->inDistrict($places['district'])->create([
        'name' => ['uk' => 'Гора', 'en' => 'Hora'],
        'kind_short' => ['uk' => 'с.'],
    ]);

    app()->setLocale('en');

    expect($settlement->label())->toBe('с. Hora (Boryspil, Kyiv)');
});

it('keeps the full label when the record or its parents are in the trash', function () {
    $places = labelPlaces();
    $settlement = Settlement::factory()->inDistrict($places['district'])->create(['name' => ['uk' => 'Гора']]);
    $settlement->delete();
    $places['district']->delete();
    $places['region']->delete();

    expect(Settlement::withTrashed()->findOrFail($settlement->id)->label())->toBe('Гора (Бориспільський, Київська)');
});

it('shows the label in the trash of settlements and streets', function () {
    $places = labelPlaces();
    $settlement = Settlement::factory()->inRegion($places['region'])->create(['name' => ['uk' => 'Бровари']]);
    $settlement->delete();

    expect(Settlement::onlyTrashed()->sole()->trashTitle())->toBe('Бровари (Київська)');
});
