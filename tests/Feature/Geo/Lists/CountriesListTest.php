<?php

use App\Http\Controllers\Admin\Geo\CountryController;
use App\Models\Geo\Country;
use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

beforeEach(fn () => app()->setLocale('uk'));

/**
 * Codes of the countries on the list page that the query opens.
 *
 * @return list<string>
 */
function listedCountryCodes(string $query = ''): array
{
    $response = test()->get('/admin/geo/countries'.($query === '' ? '' : "?{$query}"))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Geo/Countries/Index', false));

    return array_column($response->inertiaProps('items.data'), 'code');
}

it('shows 25 of 30 countries and a next page', function () {
    Country::factory()->count(30)->create();

    $this->get('/admin/geo/countries')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Geo/Countries/Index', false)
            ->where('title', 'Країни')
            ->has('items.data', CountryController::PER_PAGE)
            ->where('items.total', 30)
            ->where('items.last_page', 2));
});

it('lists countries by name in the interface language with their addresses', function () {
    $poland = Country::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Польща', 'en' => 'Poland']]);
    Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);
    Country::factory()->create(['code' => 'DE', 'name' => ['uk' => 'Німеччина', 'en' => 'Germany']]);

    expect(listedCountryCodes())->toBe(['DE', 'PL', 'UA']);

    $this->get('/admin/geo/countries')
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.data.1.name', 'Польща')
            ->where('items.data.1.showUrl', route('admin.geo.countries.show', $poland))
            ->where('items.data.1.editUrl', route('admin.geo.countries.edit', $poland))
            ->where('items.data.1.destroyUrl', route('admin.geo.countries.destroy', $poland->id))
            ->where('createUrl', route('admin.geo.countries.create'))
            ->where('trashUrl', route('admin.geo.countries.trash.index')));

    $this->withSession(['locale' => 'en'])
        ->get('/admin/geo/countries')
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.data', fn ($items) => collect($items)->pluck('code')->all() === ['DE', 'PL', 'UA']));
});

it('sorts countries by name or code', function (string $query, array $codes) {
    Country::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Польща']]);
    Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
    Country::factory()->create(['code' => 'DE', 'name' => ['uk' => 'Німеччина']]);

    expect(listedCountryCodes($query))->toBe($codes);
})->with([
    'name descending' => ['sort=name&direction=desc', ['UA', 'PL', 'DE']],
    'code' => ['sort=code', ['DE', 'PL', 'UA']],
    'code descending' => ['sort=code&direction=desc', ['UA', 'PL', 'DE']],
    'unsortable column' => ['sort=id', ['DE', 'PL', 'UA']],
]);

it('finds a country by its exact code or by its name', function (string $search, array $codes) {
    Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
    Country::factory()->create(['code' => 'GU', 'name' => ['uk' => 'Гуам']]);
    Country::factory()->create(['code' => 'UG', 'name' => ['uk' => 'Уганда']]);

    expect(listedCountryCodes('search='.urlencode($search)))->toBe($codes);
})->with([
    'code in lower case' => ['ua', ['UA']],
    'name from three characters' => ['кра', ['UA']],
    'one character' => ['u', ['GU', 'UG', 'UA']],
]);

it('hides the actions the staff member may not take', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions(['geo.countries.view', 'geo.countries.update']));

    $this->get('/admin/geo/countries')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('abilities', [
                'create' => false,
                'update' => true,
                'delete' => false,
                'trash' => false,
            ]));
});
