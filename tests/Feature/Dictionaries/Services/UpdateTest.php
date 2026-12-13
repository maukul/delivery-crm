<?php

use App\Models\Currency;
use App\Models\Service;
use Inertia\Testing\AssertableInertia as Assert;

it('opens a service for editing with its code locked', function () {
    $service = Service::factory()->create(['code' => 'standard', 'name' => ['uk' => 'Стандарт'], 'volumetric_factor' => '166.67', 'position' => 10]);

    $this->get("/admin/services/{$service->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Edit', false)
            ->where('title', 'Редагування: Стандарт')
            ->where('service.code', 'standard')
            ->where('service.scope', 'domestic')
            ->where('service.currency_id', $service->currency_id)
            ->where('service.volumetric_factor', 166.67)
            ->where('codeLocked', true));
});

it('changes the currency and the factor of a service', function () {
    $uah = Currency::factory()->base()->create();
    $usd = Currency::factory()->create(['code' => 'USD']);
    $service = Service::factory()->create(['code' => 'standard', 'name' => ['uk' => 'Стандарт'], 'currency_id' => $uah->id, 'volumetric_factor' => 250]);

    $response = $this->put("/admin/services/{$service->id}", [
        'name' => ['uk' => 'Стандарт'],
        'scope' => 'domestic',
        'currency_id' => $usd->id,
        'volumetric_factor' => '200',
        'show_in_widget' => false,
        'position' => 10,
    ])->assertRedirect('/admin/services');

    assertToast($response, 'success', 'Запис «Стандарт» збережено.');

    $this->get('/admin/services')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Index', false)
            ->where('items.data.0.currencyCode', 'USD')
            ->where('items.data.0.volumetricFactor', 200));
});

it('creates a service and returns to the list with a toast', function () {
    $uah = Currency::factory()->base()->create();

    $response = $this->post('/admin/services', [
        'name' => ['uk' => 'Експрес 12:00'],
        'code' => 'express-12',
        'scope' => 'domestic',
        'currency_id' => $uah->id,
        'volumetric_factor' => '250',
        'show_in_widget' => true,
        'position' => '20',
    ])->assertRedirect('/admin/services');

    assertToast($response, 'success', 'Запис «Експрес 12:00» збережено.');

    expect(Service::query()->sole())
        ->code->toBe('express-12')
        ->show_in_widget->toBeTrue()
        ->position->toBe(20);
});
