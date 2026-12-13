<?php

use App\Models\Currency;
use App\Models\Service;
use Illuminate\Testing\TestResponse;

/**
 * Save EUR with the active flag off.
 */
function turnOffEuro(Currency $euro): TestResponse
{
    return test()->from("/admin/currencies/{$euro->id}/edit")
        ->put("/admin/currencies/{$euro->id}", ['name' => ['uk' => 'Євро'], 'code' => 'EUR', 'rate' => '44.5', 'is_active' => false]);
}

it('keeps a currency of an active service active and out of the trash', function () {
    $euro = Currency::factory()->create(['code' => 'EUR', 'name' => ['uk' => 'Євро'], 'rate' => '44.5']);
    Service::factory()->for($euro)->create();

    turnOffEuro($euro)->assertSessionHasErrors(['is_active' => 'Валюту використовує 1 активна послуга.']);

    $this->flushSession();
    assertToast($this->delete("/admin/currencies/{$euro->id}"), 'error', 'активні дочірні записи', 'послуги — 1');

    expect($euro->refresh())
        ->is_active->toBeTrue()
        ->trashed()->toBeFalse();
});

it('turns off and trashes a currency whose only service is in the trash', function () {
    $euro = Currency::factory()->create(['code' => 'EUR', 'name' => ['uk' => 'Євро'], 'rate' => '44.5']);
    Service::factory()->for($euro)->create()->delete();

    turnOffEuro($euro)->assertSessionHasNoErrors();
    $this->delete("/admin/currencies/{$euro->id}")->assertSessionHasNoErrors();

    expect(Currency::onlyTrashed()->sole())->is_active->toBeFalse();
});

it('never moves the base currency to the trash', function () {
    $base = Currency::factory()->base()->create();

    $this->flushSession();
    assertToast($this->delete("/admin/currencies/{$base->id}"), 'error', 'базовий запис');

    expect($base->refresh()->trashed())->toBeFalse();
});
