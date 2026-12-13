<?php

use App\Models\Currency;

it('creates a currency and returns to the list with a toast', function () {
    $response = $this->post('/admin/currencies', [
        'name' => ['uk' => 'Долар США', 'en' => 'US Dollar'],
        'code' => ' usd ',
        'rate' => '41,2345',
        'is_active' => true,
    ])->assertRedirect('/admin/currencies');

    assertToast($response, 'success', 'Запис «Долар США» збережено.');

    $currency = Currency::query()->sole();
    expect($currency->code)->toBe('USD')
        ->and($currency->rate)->toBe('41.234500')
        ->and($currency->name->toArray())->toBe(['uk' => 'Долар США', 'en' => 'US Dollar'])
        ->and($currency->is_active)->toBeTrue();
});

it('saves a currency and returns to the list with a toast', function () {
    $currency = Currency::factory()->create(['code' => 'USD', 'rate' => '41']);

    $response = $this->put("/admin/currencies/{$currency->id}", [
        'name' => ['uk' => 'Долар'],
        'code' => 'USD',
        'rate' => '42.5',
        'is_active' => false,
    ])->assertRedirect('/admin/currencies');

    assertToast($response, 'success', 'Запис «Долар» збережено.');

    $currency->refresh();
    expect($currency->name->toArray())->toBe(['uk' => 'Долар'])
        ->and($currency->rate)->toBe('42.500000')
        ->and($currency->is_active)->toBeFalse();
});

it('returns to the form with the errors and saves nothing', function () {
    $currency = Currency::factory()->create(['code' => 'USD', 'rate' => '41']);

    $this->from("/admin/currencies/{$currency->id}/edit")
        ->put("/admin/currencies/{$currency->id}", ['name' => ['uk' => 'Долар'], 'code' => 'EUR', 'rate' => '0', 'is_active' => true])
        ->assertRedirect("/admin/currencies/{$currency->id}/edit")
        ->assertSessionHasErrors(['code', 'rate']);

    expect($currency->refresh()->rate)->toBe('41.000000');
});
