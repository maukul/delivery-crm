<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use Illuminate\Database\Eloquent\Model;

beforeEach(function () {
    app()->setLocale('uk');

    $this->country = Country::factory()->create(['code' => 'UA']);
    $this->region = Region::factory()->for($this->country)->create();
    $this->district = District::factory()->for($this->region)->create();
    $this->settlement = Settlement::factory()->inDistrict($this->district)->create();
    $this->streetType = StreetType::factory()->create();
});

/**
 * Every reference of a geography record to another one: the form that
 * saves it, the referenced record and the field that holds it.
 *
 * @return array<string, array{string, Closure(): array{form: array<string, mixed>, target: Model}, string}>
 */
function geoReferences(): array
{
    return [
        'country of a region' => ['regions', fn () => [
            'form' => ['name' => ['uk' => 'Нова'], 'country_id' => test()->country->id],
            'target' => test()->country,
        ], 'country_id'],
        'region of a district' => ['districts', fn () => [
            'form' => ['name' => ['uk' => 'Новий'], 'region_id' => test()->region->id],
            'target' => test()->region,
        ], 'region_id'],
        'country of a settlement' => ['settlements', fn () => [
            'form' => ['name' => ['uk' => 'Нове'], 'country_id' => test()->country->id],
            'target' => test()->country,
        ], 'country_id'],
        'region of a settlement' => ['settlements', fn () => [
            'form' => ['name' => ['uk' => 'Нове'], 'country_id' => test()->country->id, 'region_id' => test()->region->id],
            'target' => test()->region,
        ], 'region_id'],
        'district of a settlement' => ['settlements', fn () => [
            'form' => ['name' => ['uk' => 'Нове'], 'country_id' => test()->country->id, 'region_id' => test()->region->id, 'district_id' => test()->district->id],
            'target' => test()->district,
        ], 'district_id'],
        'settlement of a street' => ['streets', fn () => [
            'form' => ['name' => ['uk' => 'Нова'], 'settlement_id' => test()->settlement->id],
            'target' => test()->settlement,
        ], 'settlement_id'],
        'type of a street' => ['streets', fn () => [
            'form' => ['name' => ['uk' => 'Нова'], 'settlement_id' => test()->settlement->id, 'street_type_id' => test()->streetType->id],
            'target' => test()->streetType,
        ], 'street_type_id'],
    ];
}

/**
 * The number of records of every geography table.
 *
 * @return array<string, int>
 */
function geoRecordCounts(): array
{
    return array_map(
        fn (string $model): int => $model::withTrashed()->count(),
        ['countries' => Country::class, 'regions' => Region::class, 'districts' => District::class, 'settlements' => Settlement::class, 'streets' => Street::class, 'street-types' => StreetType::class],
    );
}

it('accepts every reference to an active record', function (string $resource, Closure $case, string $field) {
    ['form' => $form] = $case();

    $this->post("/admin/geo/{$resource}", $form)->assertSessionHasNoErrors();
})->with(geoReferences());

it('rejects every reference to a record in the trash on its field', function (string $resource, Closure $case, string $field) {
    ['form' => $form, 'target' => $target] = $case();
    // The target is moved to the trash without its children, as the trash
    // itself would refuse: only the reference of the form matters here.
    $target->newQuery()->whereKey($target->getKey())->update(['deleted_at' => now()]);
    $counts = geoRecordCounts();

    $this->post("/admin/geo/{$resource}", $form)
        ->assertSessionHasErrors([$field => __('validation.selectable')]);

    expect(geoRecordCounts())->toBe($counts);
})->with(geoReferences());

it('rejects every reference to a record that does not exist on its field', function (string $resource, Closure $case, string $field) {
    ['form' => $form] = $case();

    $this->post("/admin/geo/{$resource}", [...$form, $field => 999999])
        ->assertSessionHasErrors($field);
})->with(geoReferences());
