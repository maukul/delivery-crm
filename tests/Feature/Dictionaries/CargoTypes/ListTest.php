<?php

use App\Models\CargoType;
use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

it('lists cargo types by name', function () {
    $cargo = CargoType::factory()->create(['name' => ['uk' => 'Вантаж']]);
    CargoType::factory()->create(['name' => ['uk' => 'Документи']]);

    $this->get('/admin/cargo-types')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/CargoTypes/Index', false)
            ->where('title', 'Типи вантажу')
            ->where('items.data.0', [
                'id' => $cargo->id,
                'name' => 'Вантаж',
                'editUrl' => route('admin.cargo-types.edit', $cargo),
                'destroyUrl' => route('admin.cargo-types.destroy', $cargo->id),
            ])
            ->where('items.data.1.name', 'Документи'));
});

it('shows 25 cargo types on a page', function () {
    CargoType::factory()->count(30)->create();

    $this->get('/admin/cargo-types')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/CargoTypes/Index', false)
            ->has('items.data', 25));

    $this->get('/admin/cargo-types?page=2')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/CargoTypes/Index', false)
            ->has('items.data', 5));
});

it('finds a cargo type by part of its name', function () {
    CargoType::factory()->create(['name' => ['uk' => 'Документи']]);
    CargoType::factory()->create(['name' => ['uk' => 'Палети']]);

    $this->get('/admin/cargo-types?search=доку')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/CargoTypes/Index', false)
            ->where('items.data', fn ($items) => collect($items)->pluck('name')->all() === ['Документи']));
});

it('opens the forms with the name only and saves them with a toast', function () {
    $this->get('/admin/cargo-types/create')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/CargoTypes/Create', false)
            ->where('cargoType', ['name' => []]));

    $response = $this->post('/admin/cargo-types', ['name' => ['uk' => ' Документи ', 'en' => 'Documents']])
        ->assertRedirect('/admin/cargo-types');
    assertToast($response, 'success', 'Запис «Документи» збережено.');

    $type = CargoType::query()->sole();

    $this->get("/admin/cargo-types/{$type->id}/edit")
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/CargoTypes/Edit', false)
            ->where('cargoType', ['name' => ['uk' => 'Документи', 'en' => 'Documents']]));

    $this->put("/admin/cargo-types/{$type->id}", ['name' => ['uk' => 'Документи й листи']])
        ->assertRedirect('/admin/cargo-types');

    expect($type->refresh()->name->toArray())->toBe(['uk' => 'Документи й листи']);
});

it('asks for the permissions of cargo types', function () {
    $type = CargoType::factory()->create();
    $this->app->instance(PermissionChecker::class, new FakePermissions([]));

    $this->get('/admin/cargo-types')->assertForbidden();
    $this->get('/admin/cargo-types/create')->assertForbidden();
    $this->put("/admin/cargo-types/{$type->id}", ['name' => ['uk' => 'Тип']])->assertForbidden();
});
