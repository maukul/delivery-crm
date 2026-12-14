<?php

use App\Models\CargoType;
use App\Models\Currency;
use App\Models\DeliveryType;
use App\Models\Service;

beforeEach(function () {
    app()->setLocale('uk');
});

it('names a currency in the trash', function () {
    $eur = Currency::factory()->create(['code' => 'EUR', 'name' => ['uk' => 'Євро', 'en' => 'Euro']]);
    $eur->delete();

    $shown = Currency::withTrashed()->findOrFail($eur->id);

    expect($shown->name->get())->toBe('Євро')
        ->and($shown->optionLabel())->toBe('EUR — Євро');
});

it('names an inactive currency', function () {
    $usd = Currency::factory()->inactive()->create(['code' => 'USD', 'name' => ['uk' => 'Долар США']]);

    expect($usd->optionLabel())->toBe('USD — Долар США');
});

it('names services, delivery types and cargo types in the trash', function () {
    $service = Service::factory()->create(['name' => ['uk' => 'Фрахт']]);
    $deliveryType = DeliveryType::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Доставка до поштомата']]);
    $cargoType = CargoType::factory()->create(['name' => ['uk' => 'Палети']]);
    collect([$service, $deliveryType, $cargoType])->each->delete();

    expect(Service::withTrashed()->findOrFail($service->id)->optionLabel())->toBe('Фрахт')
        ->and(DeliveryType::withTrashed()->findOrFail($deliveryType->id)->optionLabel())->toBe('PL — Доставка до поштомата')
        ->and(CargoType::withTrashed()->findOrFail($cargoType->id)->optionLabel())->toBe('Палети');
});
