<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    app()->setLocale('uk');

    $this->ukraine = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
    $this->poland = Country::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Польща']]);

    $this->kyivRegion = Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Київська']]);
    $this->lvivRegion = Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Львівська']]);
    $this->masovia = Region::factory()->for($this->poland)->create(['name' => ['uk' => 'Мазовецьке']]);

    District::factory()->for($this->kyivRegion)->create(['name' => ['uk' => 'Броварський']]);
    District::factory()->for($this->lvivRegion)->create(['name' => ['uk' => 'Стрийський']]);
    District::factory()->for($this->masovia)->create(['name' => ['uk' => 'Варшавський']]);
});

/**
 * Names on the list page of a resource that the filter opens.
 *
 * @param  array<string, string>  $filter
 * @return list<string>
 */
function filteredGeoNames(string $resource, array $filter): array
{
    $response = test()->get("/admin/geo/{$resource}?".http_build_query(['filter' => $filter]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Geo/'.ucfirst($resource).'/Index', false));

    return array_column($response->inertiaProps('items.data'), 'name');
}

it('filters each list by its parents', function (string $resource, Closure $filter, array $names) {
    expect(filteredGeoNames($resource, $filter->call($this)))->toBe($names);
})->with([
    'regions by country' => ['regions', fn () => ['country' => (string) $this->ukraine->id], ['Київська', 'Львівська']],
    'districts by country' => ['districts', fn () => ['country' => (string) $this->poland->id], ['Варшавський']],
    'districts by region' => ['districts', fn () => ['region' => (string) $this->lvivRegion->id], ['Стрийський']],
    'districts by country and region' => ['districts', fn () => ['country' => (string) $this->ukraine->id, 'region' => (string) $this->kyivRegion->id], ['Броварський']],
    'districts by a region of another country' => ['districts', fn () => ['country' => (string) $this->poland->id, 'region' => (string) $this->kyivRegion->id], []],
    'a parent that is not a number' => ['regions', fn () => ['country' => 'abc'], []],
    'a missing parent' => ['regions', fn () => ['country' => '999999'], []],
]);

it('gives the label of every chosen filter so the lookup can show it after a reload', function () {
    $this->get('/admin/geo/districts?'.http_build_query(['filter' => ['country' => $this->ukraine->id, 'region' => $this->kyivRegion->id]]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filterValues', [
                'country' => ['id' => $this->ukraine->id, 'label' => 'Україна (UA)', 'trashed' => false],
                'region' => ['id' => $this->kyivRegion->id, 'label' => 'Київська', 'trashed' => false],
            ])
            ->where('lookupUrls', [
                'country' => route('admin.geo.lookup.search', ['kind' => 'countries']),
                'region' => route('admin.geo.lookup.search', ['kind' => 'regions']),
            ]));

    $this->get('/admin/geo/regions')
        ->assertInertia(fn (Assert $page) => $page->where('filterValues', ['country' => null]));
});
