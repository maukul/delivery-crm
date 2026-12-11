<?php

use App\Actions\Trash\MoveToTrash;
use App\Actions\Trash\RestoreFromTrash;
use App\Exceptions\TrashActionDenied;
use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use Illuminate\Database\Eloquent\Model;

/**
 * Run a trash action and return its denial, or null when it went through.
 */
function geoTrashDenial(Closure $action): ?TrashActionDenied
{
    try {
        $action();

        return null;
    } catch (TrashActionDenied $denied) {
        return $denied;
    }
}

it('keeps a record with active children out of the trash and names them with counts', function (Closure $build, string $table, int $count) {
    /** @var Model $record */
    $record = $build();

    $denied = geoTrashDenial(fn () => app(MoveToTrash::class)->handle($record::class, $record->getKey()));

    expect($denied?->reason)->toBe(TrashActionDenied::HAS_ACTIVE_CHILDREN)
        ->and($denied->details['counts'][$table])->toBe($count)
        ->and($record->fresh()->trashed())->toBeFalse();
})->with([
    'country with regions' => [fn () => tap(Country::factory()->create(), fn (Country $country) => Region::factory()->count(2)->for($country)->create()), 'regions', 2],
    'country with settlements' => [fn () => tap(Country::factory()->create(), fn (Country $country) => Settlement::factory()->count(3)->for($country)->create()), 'settlements', 3],
    'region with districts' => [fn () => tap(Region::factory()->create(), fn (Region $region) => District::factory()->count(2)->for($region)->create()), 'districts', 2],
    'region with settlements' => [fn () => tap(Region::factory()->create(), fn (Region $region) => Settlement::factory()->count(5)->inRegion($region)->create()), 'settlements', 5],
    'district with settlements' => [fn () => tap(District::factory()->create(), fn (District $district) => Settlement::factory()->count(4)->inDistrict($district)->create()), 'settlements', 4],
    'settlement with streets' => [fn () => tap(Settlement::factory()->create(), fn (Settlement $settlement) => Street::factory()->count(2)->for($settlement)->create()), 'streets', 2],
    'street type with streets' => [fn () => tap(StreetType::factory()->create(), fn (StreetType $type) => Street::factory()->for($type)->create()), 'streets', 1],
]);

it('names the active children in the interface language', function () {
    app()->setLocale('uk');
    $region = Region::factory()->create();
    Settlement::factory()->count(5)->inRegion($region)->create();

    $denied = geoTrashDenial(fn () => app(MoveToTrash::class)->handle(Region::class, $region->id));

    expect($denied?->translatedMessage())->toContain('населені пункти — 5');
});

it('moves a record whose children are all in the trash', function () {
    $district = District::factory()->create();
    Settlement::factory()->inDistrict($district)->create()->delete();

    app(MoveToTrash::class)->handle(District::class, $district->id);

    expect($district->fresh()->trashed())->toBeTrue();
});

it('restores a record only when its parent is active', function (Closure $build) {
    [$record, $parent] = $build();
    $record->delete();
    $parent->delete();

    $denied = geoTrashDenial(fn () => app(RestoreFromTrash::class)->handle($record::class, $record->getKey()));

    expect($denied?->reason)->toBe(TrashActionDenied::PARENT_TRASHED)
        ->and($denied->details['title'])->toBe($parent->trashTitle())
        ->and($record->fresh()->trashed())->toBeTrue();
})->with([
    'region in a trashed country' => [fn () => [$region = Region::factory()->create(), $region->country]],
    'district in a trashed region' => [fn () => [$district = District::factory()->create(), $district->region]],
    'settlement in a trashed country' => [fn () => [$settlement = Settlement::factory()->create(), $settlement->country]],
    'settlement in a trashed region' => [fn () => [$settlement = Settlement::factory()->inRegion()->create(), $settlement->region]],
    'settlement in a trashed district' => [fn () => [$settlement = Settlement::factory()->inDistrict()->create(), $settlement->district]],
    'street in a trashed settlement' => [fn () => [$street = Street::factory()->create(), $street->settlement]],
    'street of a trashed type' => [fn () => [$street = Street::factory()->create(), $street->streetType]],
]);

it('restores a record only when no active record duplicates it', function (Closure $build, array $fields) {
    [$record, $duplicate] = $build();

    $denied = geoTrashDenial(fn () => app(RestoreFromTrash::class)->handle($record::class, $record->getKey()));

    expect($denied?->reason)->toBe(TrashActionDenied::UNIQUE_CONFLICT)
        ->and($denied->details)->toBe(['fields' => $fields, 'id' => $duplicate->getKey()])
        ->and($record->fresh()->trashed())->toBeTrue();
})->with([
    'country with the same code' => [function () {
        $country = Country::factory()->create(['code' => 'UA']);
        $country->delete();

        return [$country, Country::factory()->create(['code' => 'UA'])];
    }, ['code']],
    'region with the same name in the country' => [function () {
        $region = Region::factory()->create(['name' => ['uk' => 'Київська']]);
        $region->delete();

        return [$region, Region::factory()->for($region->country)->create(['name' => ['uk' => 'КИЇВСЬКА']])];
    }, ['name']],
    'district with the same name in the region' => [function () {
        $district = District::factory()->create(['name' => ['uk' => 'Броварський']]);
        $district->delete();

        return [$district, District::factory()->for($district->region)->create(['name' => ['uk' => 'броварський']])];
    }, ['name']],
    'settlement duplicated across levels' => [function () {
        $settlement = Settlement::factory()->inDistrict()->create(['name' => ['uk' => 'Гора']]);
        $settlement->delete();

        return [$settlement, Settlement::factory()->inRegion($settlement->region)->create(['name' => ['uk' => 'Гора']])];
    }, ['name']],
    'street with the same type and name' => [function () {
        $street = Street::factory()->create(['name' => ['uk' => 'Шевченка']]);
        $street->delete();

        return [$street, Street::factory()->create(['settlement_id' => $street->settlement_id, 'street_type_id' => $street->street_type_id, 'name' => ['uk' => 'шевченка']])];
    }, ['street_type_id', 'name']],
    'street without a type with the same name' => [function () {
        $street = Street::factory()->withoutType()->create(['name' => ['uk' => 'Майдан']]);
        $street->delete();

        return [$street, Street::factory()->withoutType()->create(['settlement_id' => $street->settlement_id, 'name' => ['uk' => 'майдан']])];
    }, ['street_type_id', 'name']],
    'street type with the same name' => [function () {
        $type = StreetType::factory()->create(['name' => ['uk' => 'вулиця'], 'short_name' => ['uk' => 'вул.']]);
        $type->delete();

        return [$type, StreetType::factory()->create(['name' => ['uk' => 'Вулиця'], 'short_name' => ['uk' => 'в.']])];
    }, ['name']],
    'street type with the same short name' => [function () {
        $type = StreetType::factory()->create(['name' => ['uk' => 'вулиця'], 'short_name' => ['uk' => 'вул.']]);
        $type->delete();

        return [$type, StreetType::factory()->create(['name' => ['uk' => 'вуличка'], 'short_name' => ['uk' => 'Вул.']])];
    }, ['short_name']],
]);

it('restores a record with an active parent and no duplicate', function () {
    $settlement = Settlement::factory()->inDistrict()->withAliases(1)->withPostalCodes(['07400', '07401'])->create();
    $settlement->delete();

    app(RestoreFromTrash::class)->handle(Settlement::class, $settlement->id);

    expect($settlement->fresh()->trashed())->toBeFalse()
        ->and($settlement->aliases()->count())->toBe(1)
        ->and($settlement->postalCodes()->where('is_primary', true)->value('code'))->toBe('07400');
});
