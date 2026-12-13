<?php

use App\Models\Currency;
use App\Support\Admin\PermissionChecker;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

it('opens an empty active currency for creation', function () {
    $this->get('/admin/currencies/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Currencies/Create', false)
            ->where('title', 'Нова валюта')
            ->where('action', route('admin.currencies.store'))
            ->where('listUrl', route('admin.currencies.index'))
            ->where('currency', ['name' => [], 'code' => '', 'rate' => null, 'is_active' => true])
            ->where('codeLocked', false)
            ->where('isBase', false));
});

it('opens a currency for editing with its code locked and no symbol or format', function () {
    $currency = Currency::factory()->create(['code' => 'USD', 'name' => ['uk' => 'Долар США', 'en' => 'US Dollar'], 'rate' => '41.2']);

    $this->get("/admin/currencies/{$currency->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Currencies/Edit', false)
            ->where('title', 'Редагування: Долар США')
            ->where('action', route('admin.currencies.update', $currency))
            ->where('currency', ['name' => ['uk' => 'Долар США', 'en' => 'US Dollar'], 'code' => 'USD', 'rate' => '41.2', 'is_active' => true])
            ->where('codeLocked', true)
            ->where('isBase', false));

    expect(Schema::getColumnListing('currencies'))->not->toContain('symbol')->not->toContain('format');
});

it('shows the base currency with the rate of one that cannot change', function () {
    $base = Currency::factory()->base()->create();

    $this->get("/admin/currencies/{$base->id}/edit")
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Currencies/Edit', false)
            ->where('currency.rate', '1')
            ->where('isBase', true));
});

it('does not open a currency in the trash', function () {
    $currency = Currency::factory()->create();
    $currency->delete();

    $this->get("/admin/currencies/{$currency->id}/edit")->assertNotFound();
});

it('asks for the permission to create or edit currencies', function () {
    $currency = Currency::factory()->create();
    $this->app->instance(PermissionChecker::class, new FakePermissions(['currencies.view']));

    $this->get('/admin/currencies/create')->assertForbidden();
    $this->get("/admin/currencies/{$currency->id}/edit")->assertForbidden();
});
