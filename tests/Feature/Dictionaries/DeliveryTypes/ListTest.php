<?php

use App\Models\DeliveryType;
use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

it('lists delivery types by code with the code and the name', function () {
    DeliveryType::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Доставка до поштомата']]);
    $cod = DeliveryType::factory()->create(['code' => 'COD', 'name' => ['uk' => 'Накладений платіж']]);

    $this->get('/admin/delivery-types')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/DeliveryTypes/Index', false)
            ->where('title', 'Типи доставки')
            ->where('items.data.0', [
                'id' => $cod->id,
                'code' => 'COD',
                'name' => 'Накладений платіж',
                'editUrl' => route('admin.delivery-types.edit', $cod),
                'destroyUrl' => route('admin.delivery-types.destroy', $cod->id),
            ])
            ->where('items.data.1.code', 'PL'));
});

it('sorts delivery types by name or by code descending', function (string $query, array $codes) {
    DeliveryType::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Доставка до поштомата']]);
    DeliveryType::factory()->create(['code' => 'COD', 'name' => ['uk' => 'Накладений платіж']]);

    $this->get("/admin/delivery-types?{$query}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/DeliveryTypes/Index', false)
            ->where('items.data', fn ($items) => collect($items)->pluck('code')->all() === $codes));
})->with([
    'name' => ['sort=name', ['PL', 'COD']],
    'code descending' => ['sort=code&direction=desc', ['PL', 'COD']],
]);

it('opens the forms with the code locked only when editing', function () {
    $type = DeliveryType::factory()->create(['code' => 'COD', 'name' => ['uk' => 'Накладений платіж']]);

    $this->get('/admin/delivery-types/create')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/DeliveryTypes/Create', false)
            ->where('deliveryType', ['name' => [], 'code' => ''])
            ->where('codeLocked', false));

    $this->get("/admin/delivery-types/{$type->id}/edit")
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/DeliveryTypes/Edit', false)
            ->where('title', 'Редагування: Накладений платіж')
            ->where('deliveryType', ['name' => ['uk' => 'Накладений платіж'], 'code' => 'COD'])
            ->where('codeLocked', true));
});

it('asks for the permissions of delivery types', function () {
    $type = DeliveryType::factory()->create();
    $this->app->instance(PermissionChecker::class, new FakePermissions([]));

    $this->get('/admin/delivery-types')->assertForbidden();
    $this->get('/admin/delivery-types/create')->assertForbidden();
    $this->get("/admin/delivery-types/{$type->id}/edit")->assertForbidden();
    $this->post('/admin/delivery-types', ['name' => ['uk' => 'Тип'], 'code' => 'NEW'])->assertForbidden();
});
