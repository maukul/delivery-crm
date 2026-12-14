<?php

use App\Enums\ServiceScope;
use App\Models\Currency;
use App\Models\Service;
use App\Support\Dictionaries\DictionaryOptions;

beforeEach(function () {
    app()->setLocale('uk');
});

it('narrows services by scope and the widget together', function () {
    $uah = Currency::factory()->base()->create();
    $first = Service::factory()->domestic()->inWidget()->create([
        'code' => 'service-a',
        'name' => ['uk' => 'Послуга A'],
        'currency_id' => $uah->id,
        'volumetric_factor' => 166.67,
    ]);
    Service::factory()->domestic()->create(['code' => 'service-b']);
    Service::factory()->international()->inWidget()->create(['code' => 'service-c']);

    expect(DictionaryOptions::services(ServiceScope::Domestic, widget: true))->toBe([[
        'value' => $first->id,
        'label' => 'Послуга A',
        'code' => 'service-a',
        'scope' => 'domestic',
        'currencyCode' => 'UAH',
        'volumetricFactor' => 166.67,
    ]]);
});

it('narrows services by one condition at a time', function () {
    Service::factory()->domestic()->create(['code' => 'service-a', 'position' => 10]);
    Service::factory()->international()->inWidget()->create(['code' => 'service-b', 'position' => 20]);

    $codes = fn (?ServiceScope $scope = null, ?bool $widget = null): array => array_column(DictionaryOptions::services($scope, $widget), 'code');

    expect($codes())->toBe(['service-a', 'service-b'])
        ->and($codes(ServiceScope::International))->toBe(['service-b'])
        ->and($codes(widget: false))->toBe(['service-a']);
});

it('offers the intra-city service by its code', function () {
    Service::factory()->create(['code' => Service::CODE_INTRA_CITY]);

    expect(array_column(DictionaryOptions::services(), 'code'))->toContain('express-city');
});

it('orders services by position in every language', function (string $locale) {
    app()->setLocale($locale);
    Service::factory()->create(['code' => 'aviation-express', 'name' => ['uk' => 'Авіа Експрес', 'en' => 'Air Express'], 'position' => 80]);
    Service::factory()->create(['code' => 'standard', 'name' => ['uk' => 'Стандарт', 'en' => 'Standard'], 'position' => 10]);

    expect(array_column(DictionaryOptions::services(), 'code'))->toBe(['standard', 'aviation-express']);
})->with(['uk', 'en']);

it('shows the new currency and factor of a changed service', function () {
    $uah = Currency::factory()->base()->create();
    $usd = Currency::factory()->create(['code' => 'USD']);
    $service = Service::factory()->create(['currency_id' => $uah->id, 'volumetric_factor' => 250]);

    $service->update(['currency_id' => $usd->id, 'volumetric_factor' => 200]);

    expect(DictionaryOptions::services()[0])
        ->currencyCode->toBe('USD')
        ->volumetricFactor->toBe(200.0);
});
