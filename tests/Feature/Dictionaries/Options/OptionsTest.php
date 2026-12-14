<?php

use App\Models\CargoType;
use App\Models\DeliveryType;
use App\Models\Service;
use App\Support\Dictionaries\DictionaryOptions;

beforeEach(function () {
    app()->setLocale('uk');
});

it('offers only services outside the trash', function () {
    Service::factory()->create(['name' => ['uk' => 'Стандарт'], 'position' => 10]);
    Service::factory()->create(['name' => ['uk' => 'Фрахт'], 'position' => 20])->delete();

    expect(array_column(DictionaryOptions::services(), 'label'))->toBe(['Стандарт']);
});

it('labels delivery types by code and name in code order', function () {
    $locker = DeliveryType::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Доставка до поштомата']]);
    $cash = DeliveryType::factory()->create(['code' => 'COD', 'name' => ['uk' => 'Накладений платіж']]);
    DeliveryType::factory()->create(['code' => 'EP'])->delete();

    expect(DictionaryOptions::deliveryTypes())->toBe([
        ['value' => $cash->id, 'label' => 'COD — Накладений платіж'],
        ['value' => $locker->id, 'label' => 'PL — Доставка до поштомата'],
    ]);
});

it('labels cargo types by name in name order', function () {
    $parcels = CargoType::factory()->create(['name' => ['uk' => 'Посилки']]);
    $documents = CargoType::factory()->create(['name' => ['uk' => 'Документи']]);
    CargoType::factory()->create(['name' => ['uk' => 'Архів']])->delete();

    expect(DictionaryOptions::cargoTypes())->toBe([
        ['value' => $documents->id, 'label' => 'Документи'],
        ['value' => $parcels->id, 'label' => 'Посилки'],
    ]);
});

it('labels options in the interface language', function () {
    DeliveryType::factory()->create(['code' => 'COD', 'name' => ['uk' => 'Накладений платіж', 'en' => 'Cash on delivery']]);
    app()->setLocale('en');

    expect(array_column(DictionaryOptions::deliveryTypes(), 'label'))->toBe(['COD — Cash on delivery']);
});
