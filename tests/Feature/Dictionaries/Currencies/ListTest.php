<?php

use App\Models\Currency;
use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

/**
 * UAH, an inactive USD at 41.234567 and EUR at 44.5.
 */
function seedListCurrencies(): void
{
    Currency::factory()->base()->create();
    Currency::factory()->inactive()->create(['code' => 'USD', 'name' => ['uk' => 'Долар США', 'en' => 'US Dollar'], 'rate' => '41.234567']);
    Currency::factory()->create(['code' => 'EUR', 'name' => ['uk' => 'Євро', 'en' => 'Euro'], 'rate' => '44.5']);
}

it('lists currencies by code with their rates without trailing zeros', function () {
    seedListCurrencies();

    $this->get('/admin/currencies')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Currencies/Index', false)
            ->where('title', 'Валюти')
            ->where('items.data.0.code', 'EUR')
            ->where('items.data.0.name', 'Євро')
            ->where('items.data.0.rate', '44.5')
            ->where('items.data.0.isActive', true)
            ->where('items.data.0.isBase', false)
            ->where('items.data.1.code', 'UAH')
            ->where('items.data.1.rate', '1')
            ->where('items.data.1.isBase', true)
            ->where('items.data.2.code', 'USD')
            ->where('items.data.2.rate', '41.234567')
            ->where('items.data.2.isActive', false)
            ->has('items.data.2.rateChangedAt')
            ->where('items.data.2.editUrl', route('admin.currencies.edit', Currency::query()->where('code', 'USD')->value('id')))
            ->where('createUrl', route('admin.currencies.create'))
            ->where('trashUrl', route('admin.currencies.trash.index')));
});

it('shows the names in the interface language', function () {
    seedListCurrencies();

    $this->withSession(['locale' => 'en'])
        ->get('/admin/currencies')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Currencies/Index', false)
            ->where('items.data.0.name', 'Euro')
            ->where('items.data.1.name', 'Hryvnia'));
});

it('filters currencies by the active flag', function (string $value, array $codes) {
    seedListCurrencies();

    $this->get("/admin/currencies?filter[active]={$value}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Currencies/Index', false)
            ->where('items.data', fn ($items) => collect($items)->pluck('code')->all() === $codes));
})->with([
    'inactive' => ['0', ['USD']],
    'active' => ['1', ['EUR', 'UAH']],
    'unknown value' => ['maybe', ['EUR', 'UAH', 'USD']],
]);

it('sorts currencies by code or name', function (string $query, array $codes) {
    seedListCurrencies();

    $this->get("/admin/currencies?{$query}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Currencies/Index', false)
            ->where('items.data', fn ($items) => collect($items)->pluck('code')->all() === $codes));
})->with([
    'code descending' => ['sort=code&direction=desc', ['USD', 'UAH', 'EUR']],
    'name' => ['sort=name', ['UAH', 'USD', 'EUR']],
]);

it('hides the actions the staff member may not take', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions(['currencies.view', 'currencies.update']));

    $this->get('/admin/currencies')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Currencies/Index', false)
            ->where('abilities', ['create' => false, 'update' => true, 'delete' => false, 'trash' => false]));
});

it('asks for the permission to view currencies', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions([]));

    $this->get('/admin/currencies')->assertForbidden();
});
