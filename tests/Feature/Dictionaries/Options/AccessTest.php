<?php

use App\Models\CargoType;
use App\Models\Currency;
use App\Models\DeliveryType;
use App\Models\Service;
use App\Support\Admin\PermissionChecker;
use App\Support\Dictionaries\DictionaryOptions;
use Tests\Support\Admin\FakePermissions;

it('builds options for someone who may not view the dictionary lists', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions([]));
    Service::factory()->create();
    DeliveryType::factory()->create();
    CargoType::factory()->create();

    expect(DictionaryOptions::currencies())->toHaveCount(1)
        ->and(DictionaryOptions::currencyFilter())->toHaveCount(1)
        ->and(DictionaryOptions::services())->toHaveCount(1)
        ->and(DictionaryOptions::deliveryTypes())->toHaveCount(1)
        ->and(DictionaryOptions::cargoTypes())->toHaveCount(1)
        ->and(Currency::count())->toBe(1);
});
