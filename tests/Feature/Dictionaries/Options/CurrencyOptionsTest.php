<?php

use App\Models\Currency;
use App\Support\Dictionaries\DictionaryOptions;

beforeEach(function () {
    app()->setLocale('uk');
});

it('offers only active currencies outside the trash, labelled by code and name', function () {
    $uah = Currency::factory()->base()->create();
    $eur = Currency::factory()->create(['code' => 'EUR', 'name' => ['uk' => 'Євро']]);
    Currency::factory()->inactive()->create(['code' => 'USD']);
    Currency::factory()->create(['code' => 'GBP'])->delete();

    expect(DictionaryOptions::currencies())->toBe([
        ['value' => $eur->id, 'label' => 'EUR — Євро'],
        ['value' => $uah->id, 'label' => 'UAH — Гривня'],
    ]);
});

it('offers every currency outside the trash to the filter, labelled by code', function () {
    $usd = Currency::factory()->inactive()->create(['code' => 'USD']);
    $eur = Currency::factory()->create(['code' => 'EUR']);
    Currency::factory()->create(['code' => 'GBP'])->delete();

    expect(DictionaryOptions::currencyFilter())->toBe([
        ['value' => $eur->id, 'label' => 'EUR'],
        ['value' => $usd->id, 'label' => 'USD'],
    ]);
});
