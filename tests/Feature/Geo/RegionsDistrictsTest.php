<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

beforeEach(function () {
    app()->setLocale('uk');

    $this->ukraine = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);
    $this->kyivRegion = Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Київська', 'en' => 'Kyiv']]);
});

it('creates a region in a country and returns to the list with a toast', function () {
    $response = $this->post('/admin/geo/regions', [
        'name' => ['uk' => ' Львівська ', 'en' => 'Lviv'],
        'country_id' => $this->ukraine->id,
    ])->assertRedirect('/admin/geo/regions');

    assertToast($response, 'success', 'Запис «Львівська» збережено.');

    $region = Region::query()->where('name->uk', 'Львівська')->sole();
    expect($region->country_id)->toBe($this->ukraine->id)
        ->and($region->name->toArray())->toBe(['uk' => 'Львівська', 'en' => 'Lviv']);
});

it('rejects the name of a region already in the country', function (string $name) {
    $this->post('/admin/geo/regions', ['name' => ['uk' => $name], 'country_id' => $this->ukraine->id])
        ->assertSessionHasErrors('name.uk');

    expect(Region::query()->count())->toBe(1);
})->with(['other case and spaces' => ' київська ', 'same' => 'Київська']);

it('compares names with apostrophes of any form', function () {
    Region::factory()->for($this->ukraine)->create(['name' => ['uk' => "Кам'янська"]]);

    $this->post('/admin/geo/regions', ['name' => ['uk' => 'Кам’янська'], 'country_id' => $this->ukraine->id])
        ->assertSessionHasErrors('name.uk');
});

it('takes the name of a region in another country or in the trash', function () {
    $poland = Country::factory()->create(['code' => 'PL']);
    Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Одеська']])->delete();

    $this->post('/admin/geo/regions', ['name' => ['uk' => 'Київська'], 'country_id' => $poland->id])
        ->assertSessionHasNoErrors();
    $this->post('/admin/geo/regions', ['name' => ['uk' => 'Одеська'], 'country_id' => $this->ukraine->id])
        ->assertSessionHasNoErrors();

    expect(Region::query()->count())->toBe(3);
});

it('saves a region under its own name', function () {
    $this->put("/admin/geo/regions/{$this->kyivRegion->id}", [
        'name' => ['uk' => 'КИЇВСЬКА', 'en' => 'Kyiv'],
        'country_id' => $this->ukraine->id,
    ])->assertSessionHasNoErrors()->assertRedirect('/admin/geo/regions');

    expect($this->kyivRegion->refresh()->name->get('uk'))->toBe('КИЇВСЬКА');
});

it('rejects a parent in the trash or one that does not exist', function (string $resource, Closure $payload) {
    [$data, $field] = $payload->call($this);

    $this->post("/admin/geo/{$resource}", $data)->assertSessionHasErrors($field);
})->with([
    'region in a country in the trash' => ['regions', function () {
        $country = Country::factory()->create();
        $country->delete();

        return [['name' => ['uk' => 'Нова'], 'country_id' => $country->id], 'country_id'];
    }],
    'region in a missing country' => ['regions', fn () => [['name' => ['uk' => 'Нова'], 'country_id' => 999999], 'country_id']],
    'region without a country' => ['regions', fn () => [['name' => ['uk' => 'Нова']], 'country_id']],
    'district in a region in the trash' => ['districts', function () {
        $region = Region::factory()->create();
        $region->delete();

        return [['name' => ['uk' => 'Новий'], 'region_id' => $region->id], 'region_id'];
    }],
    'district in a region that is not a number' => ['districts', fn () => [['name' => ['uk' => 'Новий'], 'region_id' => 'abc'], 'region_id']],
]);

it('creates a district in a region and keeps names unique within the region', function () {
    $this->post('/admin/geo/districts', ['name' => ['uk' => 'Броварський'], 'region_id' => $this->kyivRegion->id])
        ->assertRedirect('/admin/geo/districts');

    $this->post('/admin/geo/districts', ['name' => ['uk' => ' броварський '], 'region_id' => $this->kyivRegion->id])
        ->assertSessionHasErrors('name.uk');

    $otherRegion = Region::factory()->for($this->ukraine)->create();
    $this->post('/admin/geo/districts', ['name' => ['uk' => 'Броварський'], 'region_id' => $otherRegion->id])
        ->assertSessionHasNoErrors();

    expect(District::query()->count())->toBe(2);
});

it('shows a district with its region and country', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions(['geo.districts.view', 'geo.districts.delete']));
    $district = District::factory()->for($this->kyivRegion)->create(['name' => ['uk' => 'Броварський', 'en' => 'Brovary']]);

    $this->get("/admin/geo/districts/{$district->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Districts/Show', false)
            ->where('title', 'Броварський (Київська)')
            ->where('district.name', ['uk' => 'Броварський', 'en' => 'Brovary'])
            ->where('district.region', 'Київська')
            ->where('district.country', 'Україна')
            ->where('abilities', ['update' => false, 'delete' => true])
            ->where('editUrl', route('admin.geo.districts.edit', $district))
            ->where('destroyUrl', route('admin.geo.districts.destroy', $district->id)));
});

it('shows a region with its country', function () {
    $this->get("/admin/geo/regions/{$this->kyivRegion->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Regions/Show', false)
            ->where('title', 'Київська')
            ->where('region.name', ['uk' => 'Київська', 'en' => 'Kyiv'])
            ->where('region.country', 'Україна'));
});

it('opens the forms with the chosen parent labelled for the lookup', function () {
    $district = District::factory()->for($this->kyivRegion)->create(['name' => ['uk' => 'Броварський']]);

    $this->get("/admin/geo/regions/{$this->kyivRegion->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Regions/Edit', false)
            ->where('title', 'Редагування: Київська')
            ->where('action', route('admin.geo.regions.update', $this->kyivRegion))
            ->where('region', ['name' => ['uk' => 'Київська', 'en' => 'Kyiv'], 'country_id' => $this->ukraine->id])
            ->where('choices.country', ['id' => $this->ukraine->id, 'label' => 'Україна (UA)', 'trashed' => false])
            ->where('lookupUrls.country', route('admin.geo.lookup.search', ['kind' => 'countries'])));

    $this->get("/admin/geo/districts/{$district->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Districts/Edit', false)
            ->where('district', ['name' => ['uk' => 'Броварський'], 'region_id' => $this->kyivRegion->id])
            ->where('choices.region', ['id' => $this->kyivRegion->id, 'label' => 'Київська', 'trashed' => false])
            ->where('lookupUrls.region', route('admin.geo.lookup.search', ['kind' => 'regions'])));

    $this->get('/admin/geo/districts/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Districts/Create', false)
            ->where('title', 'Новий район')
            ->where('district', ['name' => [], 'region_id' => null])
            ->where('choices.region', null));
});

it('lists regions and districts by name with their parents', function () {
    $lviv = Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Львівська']]);
    District::factory()->for($lviv)->create(['name' => ['uk' => 'Стрийський']]);
    District::factory()->for($this->kyivRegion)->create(['name' => ['uk' => 'Броварський']]);

    $this->get('/admin/geo/regions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Regions/Index', false)
            ->where('title', 'Області')
            ->where('items.data.0.name', 'Київська')
            ->where('items.data.0.country', 'Україна')
            ->where('items.data.0.showUrl', route('admin.geo.regions.show', $this->kyivRegion))
            ->where('items.data.1.name', 'Львівська'));

    $this->get('/admin/geo/districts?sort=name&direction=desc')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Districts/Index', false)
            ->where('title', 'Райони')
            ->where('items.data.0.name', 'Стрийський')
            ->where('items.data.0.region', 'Львівська')
            ->where('items.data.0.country', 'Україна')
            ->where('items.data.1.name', 'Броварський'));
});

it('does not open a region or district in the trash', function (string $resource, string $suffix) {
    $record = $resource === 'regions' ? Region::factory()->create() : District::factory()->create();
    $record->delete();

    $this->get("/admin/geo/{$resource}/{$record->id}{$suffix}")->assertNotFound();
})->with(['regions', 'districts'])->with(['show' => '', 'edit' => '/edit']);

it('asks for the permission of each action', function (string $resource, string $method, string $uri, string $action) {
    $district = District::factory()->for($this->kyivRegion)->create(['name' => ['uk' => 'Броварський']]);
    $id = $resource === 'regions' ? $this->kyivRegion->id : $district->id;
    $uri = "/admin/geo/{$resource}".str_replace('{id}', (string) $id, $uri);
    $payload = $resource === 'regions'
        ? ['name' => ['uk' => 'Київська'], 'country_id' => $this->ukraine->id]
        : ['name' => ['uk' => 'Броварський'], 'region_id' => $this->kyivRegion->id];

    $this->app->instance(PermissionChecker::class, new FakePermissions([]));
    $this->call($method, $uri, $payload)->assertForbidden();

    $this->app->instance(PermissionChecker::class, new FakePermissions(["geo.{$resource}.{$action}"]));
    expect($this->call($method, $uri, $payload)->status())->not->toBe(403);
})->with(['regions', 'districts'])->with([
    'index' => ['GET', '', 'view'],
    'show' => ['GET', '/{id}', 'view'],
    'create' => ['GET', '/create', 'create'],
    'store' => ['POST', '', 'create'],
    'edit' => ['GET', '/{id}/edit', 'update'],
    'update' => ['PUT', '/{id}', 'update'],
]);
