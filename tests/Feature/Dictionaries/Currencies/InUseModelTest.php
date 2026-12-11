<?php

use App\Exceptions\CurrencyInUse;
use App\Exceptions\TrashActionDenied;
use App\Models\Currency;
use App\Models\Service;

it('stays out of the trash while active services use it', function () {
    app()->setLocale('uk');
    $currency = Currency::factory()->create();
    Service::factory()->for($currency)->create();

    $denial = trashDenial(fn () => $currency->delete());

    expect($denial->reason)->toBe(TrashActionDenied::HAS_ACTIVE_CHILDREN)
        ->and($denial->translatedMessage())->toContain('Послуги — 1')
        ->and($currency->fresh()->trashed())->toBeFalse();
});

it('stays active while active services use it', function () {
    $currency = Currency::factory()->create();
    Service::factory()->for($currency)->count(2)->create();

    try {
        $currency->update(['is_active' => false]);
        $this->fail('The currency became inactive.');
    } catch (CurrencyInUse $inUse) {
        expect($inUse->services)->toBe(2);
    }

    expect($currency->fresh()->is_active)->toBeTrue();
});

it('lets go once its services are in the trash', function () {
    $currency = Currency::factory()->create();
    Service::factory()->for($currency)->create()->delete();

    $currency->update(['is_active' => false]);
    $currency->delete();

    expect($currency->fresh())->is_active->toBeFalse()->trashed()->toBeTrue();
});

it('lists the services that use it', function () {
    $currency = Currency::factory()->create();
    $service = Service::factory()->for($currency)->create();

    expect($currency->services->pluck('id')->all())->toBe([$service->id]);
});
