<?php

use App\Models\Currency;
use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

it('opens a new service with the factor of 250, out of the widget and with no scope', function () {
    Currency::factory()->create(['code' => 'USD', 'name' => ['uk' => 'Долар США']]);
    Currency::factory()->inactive()->create(['code' => 'EUR']);

    $this->get('/admin/services/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Create', false)
            ->where('title', 'Нова послуга')
            ->where('action', route('admin.services.store'))
            ->where('service', [
                'name' => [],
                'code' => '',
                'scope' => null,
                'currency_id' => null,
                'volumetric_factor' => 250,
                'show_in_widget' => false,
                'position' => 10,
            ])
            ->where('codeLocked', false)
            ->where('currencies', fn ($options) => collect($options)->pluck('label')->all() === ['USD — Долар США'])
            ->has('scopes', 2));
});

it('asks for the permission to create services', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions(['services.view']));

    $this->get('/admin/services/create')->assertForbidden();
});
