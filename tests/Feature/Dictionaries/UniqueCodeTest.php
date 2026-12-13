<?php

use App\Models\Currency;
use App\Models\DeliveryType;
use App\Models\Service;

it('refuses a code that an active record already has', function (string $model, string $resource, string $code, array $form, string $typed) {
    $model::factory()->create(['code' => $code]);

    $this->from("/admin/{$resource}/create")
        ->post("/admin/{$resource}", [...$form, 'code' => $typed])
        ->assertSessionHasErrors('code');

    expect($model::query()->count())->toBe(1);
})->with([
    'services' => fn () => [Service::class, 'services', 'standard', ['name' => ['uk' => 'Стандарт'], 'scope' => 'domestic', 'currency_id' => Currency::factory()->create()->id, 'volumetric_factor' => 250, 'show_in_widget' => false, 'position' => 10], 'standard'],
    'delivery types' => fn () => [DeliveryType::class, 'delivery-types', 'COD', ['name' => ['uk' => 'Накладений платіж']], 'cod'],
    'currencies' => fn () => [Currency::class, 'currencies', 'USD', ['name' => ['uk' => 'Долар США'], 'rate' => '41', 'is_active' => true], 'usd'],
]);

it('takes the code of a record in the trash and refuses to restore that record then', function (DictionaryCase $dictionary) {
    $this->post("/admin/{$dictionary->resource}", $dictionary->form())->assertSessionHasNoErrors();
    $first = $dictionary->soleId();
    $this->delete("/admin/{$dictionary->resource}/{$first}");

    $this->post("/admin/{$dictionary->resource}", $dictionary->form())->assertSessionHasNoErrors();
    $active = $dictionary->model::query()->sole()->getKey();

    $this->flushSession();
    $response = $this->patch("/admin/{$dictionary->resource}/trash/{$first}/restore");

    assertToast($response, 'error', 'не можна відновити', "активний запис #{$active}", 'код');
    expect($dictionary->model::onlyTrashed()->whereKey($first)->exists())->toBeTrue();
})->with('dictionaries with a code');
