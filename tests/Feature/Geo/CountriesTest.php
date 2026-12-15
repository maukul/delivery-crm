<?php

use App\Models\Geo\Country;
use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

beforeEach(fn () => app()->setLocale('uk'));

it('creates a country with a trimmed upper-case code and returns to the list with a toast', function () {
    $response = $this->post('/admin/geo/countries', [
        'name' => ['uk' => 'Україна', 'en' => 'Ukraine'],
        'code' => ' ua ',
    ])->assertRedirect('/admin/geo/countries');

    assertToast($response, 'success', 'Запис «Україна» збережено.');

    $country = Country::query()->sole();
    expect($country->code)->toBe('UA')
        ->and($country->name->toArray())->toBe(['uk' => 'Україна', 'en' => 'Ukraine']);
});

it('rejects a code that is not two Latin letters', function (string $code) {
    $this->from('/admin/geo/countries/create')
        ->post('/admin/geo/countries', ['name' => ['uk' => 'Україна'], 'code' => $code])
        ->assertRedirect('/admin/geo/countries/create')
        ->assertSessionHasErrors('code');

    expect(Country::query()->count())->toBe(0);
})->with(['three letters' => 'UKR', 'a digit' => 'U1', 'empty' => '', 'Cyrillic' => 'УА']);

it('rejects the code of an active country', function () {
    Country::factory()->create(['code' => 'UA']);

    $this->post('/admin/geo/countries', ['name' => ['uk' => 'Україна'], 'code' => 'ua'])
        ->assertSessionHasErrors('code');

    expect(Country::query()->count())->toBe(1);
});

it('takes the code of a country in the trash', function () {
    Country::factory()->create(['code' => 'UA'])->delete();

    $this->post('/admin/geo/countries', ['name' => ['uk' => 'Україна'], 'code' => 'UA'])
        ->assertSessionHasNoErrors();

    expect(Country::query()->where('code', 'UA')->count())->toBe(1);
});

it('saves a country under its own code and returns to the list with a toast', function () {
    $country = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Украина']]);

    $response = $this->put("/admin/geo/countries/{$country->id}", [
        'name' => ['uk' => 'Україна'],
        'code' => 'ua',
    ])->assertRedirect('/admin/geo/countries');

    assertToast($response, 'success', 'Запис «Україна» збережено.');

    expect($country->refresh()->name->toArray())->toBe(['uk' => 'Україна'])
        ->and($country->code)->toBe('UA');
});

it('does not move a country to the code of another active country', function () {
    Country::factory()->create(['code' => 'PL']);
    $country = Country::factory()->create(['code' => 'UA']);

    $this->from("/admin/geo/countries/{$country->id}/edit")
        ->put("/admin/geo/countries/{$country->id}", ['name' => ['uk' => 'Україна'], 'code' => 'PL'])
        ->assertRedirect("/admin/geo/countries/{$country->id}/edit")
        ->assertSessionHasErrors('code');

    expect($country->refresh()->code)->toBe('UA');
});

it('opens the create form', function () {
    $this->get('/admin/geo/countries/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Countries/Create', false)
            ->where('title', 'Нова країна')
            ->where('action', route('admin.geo.countries.store'))
            ->where('listUrl', route('admin.geo.countries.index'))
            ->where('country', ['name' => [], 'code' => '']));
});

it('opens the edit form with every translation of the name', function () {
    $country = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);

    $this->get("/admin/geo/countries/{$country->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Countries/Edit', false)
            ->where('title', 'Редагування: Україна')
            ->where('action', route('admin.geo.countries.update', $country))
            ->where('showUrl', route('admin.geo.countries.show', $country))
            ->where('country', ['name' => ['uk' => 'Україна', 'en' => 'Ukraine'], 'code' => 'UA']));
});

it('shows a country with the actions the staff member may take', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions(['geo.countries.view', 'geo.countries.update']));
    $country = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);

    $this->get("/admin/geo/countries/{$country->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Countries/Show', false)
            ->where('title', 'Україна (UA)')
            ->where('country', ['name' => ['uk' => 'Україна', 'en' => 'Ukraine'], 'code' => 'UA'])
            ->where('abilities', ['update' => true, 'delete' => false])
            ->where('editUrl', route('admin.geo.countries.edit', $country))
            ->where('destroyUrl', route('admin.geo.countries.destroy', $country->id))
            ->where('listUrl', route('admin.geo.countries.index')));
});

it('does not open a country in the trash', function (string $suffix) {
    $country = Country::factory()->create();
    $country->delete();

    $this->get("/admin/geo/countries/{$country->id}{$suffix}")->assertNotFound();
})->with(['show' => '', 'edit' => '/edit']);

it('asks for the permission of each action', function (string $method, string $uri, string $permission) {
    $country = Country::factory()->create(['code' => 'UA']);
    $uri = str_replace('{id}', (string) $country->id, $uri);
    $payload = ['name' => ['uk' => 'Україна'], 'code' => 'UA'];

    $this->app->instance(PermissionChecker::class, new FakePermissions([]));
    $this->call($method, $uri, $payload)->assertForbidden();

    $this->app->instance(PermissionChecker::class, new FakePermissions([$permission]));
    expect($this->call($method, $uri, $payload)->status())->not->toBe(403);
})->with([
    'index' => ['GET', '/admin/geo/countries', 'geo.countries.view'],
    'show' => ['GET', '/admin/geo/countries/{id}', 'geo.countries.view'],
    'create' => ['GET', '/admin/geo/countries/create', 'geo.countries.create'],
    'store' => ['POST', '/admin/geo/countries', 'geo.countries.create'],
    'edit' => ['GET', '/admin/geo/countries/{id}/edit', 'geo.countries.update'],
    'update' => ['PUT', '/admin/geo/countries/{id}', 'geo.countries.update'],
]);
