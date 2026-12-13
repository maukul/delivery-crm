<?php

use App\Models\Activity;
use App\Models\Currency;

it('logs the old and the new rate', function () {
    $currency = Currency::factory()->create(['code' => 'USD', 'rate' => '41']);

    $this->put("/admin/currencies/{$currency->id}", ['name' => $currency->name->toArray(), 'code' => 'USD', 'rate' => '42', 'is_active' => true])
        ->assertSessionHasNoErrors();

    $changes = Activity::query()->where('event', 'updated')->sole()->attribute_changes;

    expect($changes->get('old'))->toMatchArray(['rate' => '41.000000'])
        ->and($changes->get('attributes'))->toMatchArray(['rate' => '42.000000']);
});
