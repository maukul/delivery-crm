<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use Illuminate\Database\Eloquent\Model;

it('creates a valid record from every factory', function (string $model) {
    /** @var class-string<Model> $model */
    $records = $model::factory()->count(3)->create();

    expect($records)->toHaveCount(3)
        ->and($model::query()->count())->toBe(3);
})->with([Country::class, Region::class, District::class, Settlement::class, StreetType::class, Street::class]);

it('generates country codes that tests never name', function () {
    $codes = Country::factory()->count(40)->create()->pluck('code');

    expect($codes->unique())->toHaveCount(40)
        ->and($codes->every(fn (string $code) => preg_match('/^(X[A-Z]|Q[M-Z])$/', $code) === 1))->toBeTrue();
});

it('saves names with the typographic apostrophe whatever the input', function () {
    $region = Region::factory()->create(['name' => ['uk' => "Прип'ятська", 'en' => 'Pryp’iatska']]);
    $district = District::factory()->create(['name' => ['uk' => 'Припʼятський']]);

    expect($region->fresh()->name->toArray())->toBe(['uk' => 'Прип’ятська', 'en' => 'Pryp’iatska'])
        ->and($district->fresh()->name->get('uk'))->toBe('Прип’ятський');
});

it('places a settlement consistently in a district, a region or a country', function () {
    $inDistrict = Settlement::factory()->inDistrict()->create();
    $inRegion = Settlement::factory()->inRegion()->create();
    $inCountry = Settlement::factory()->create();

    expect($inDistrict->district->region_id)->toBe($inDistrict->region_id)
        ->and($inDistrict->region->country_id)->toBe($inDistrict->country_id)
        ->and($inRegion->region->country_id)->toBe($inRegion->country_id)
        ->and($inRegion->district_id)->toBeNull()
        ->and($inCountry->region_id)->toBeNull();
});

it('creates alternative names and postal codes in order with the first code primary', function () {
    $settlement = Settlement::factory()->withAliases(2)->withPostalCodes(['07400', '07401'])->create();

    expect($settlement->aliases()->pluck('position')->all())->toBe([1, 2])
        ->and($settlement->postalCodes->map->only('code', 'is_primary')->all())->toBe([
            ['code' => '07400', 'is_primary' => true],
            ['code' => '07401', 'is_primary' => false],
        ]);
});

it('normalizes apostrophes in alternative names and street names', function () {
    $settlement = Settlement::factory()->create();
    $alias = $settlement->aliases()->create(['name' => "Прип'ять", 'position' => 1]);
    $street = Street::factory()->create(['name' => ['uk' => "Об'їзна"]]);

    expect($alias->fresh()->name)->toBe('Прип’ять')
        ->and($street->fresh()->name->get('uk'))->toBe('Об’їзна');
});
