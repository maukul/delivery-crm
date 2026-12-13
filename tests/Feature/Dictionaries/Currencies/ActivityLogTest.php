<?php

use App\Models\Activity;
use App\Models\Currency;
use Carbon\CarbonImmutable;

it('logs the old and the new rate with the author and the time', function () {
    $currency = Currency::factory()->create(['code' => 'USD', 'rate' => '41']);
    CarbonImmutable::setTestNow('2026-12-13 10:15:00');

    $this->put("/admin/currencies/{$currency->id}", ['name' => $currency->name->toArray(), 'code' => 'USD', 'rate' => '42', 'is_active' => true])
        ->assertSessionHasNoErrors();

    $activity = Activity::query()->where('event', 'updated')->sole();
    $changes = $activity->attribute_changes;

    expect($activity->causer_id)->toBeNull()
        ->and($activity->created_at->equalTo(CarbonImmutable::parse('2026-12-13 10:15:00')))->toBeTrue()
        ->and($changes->get('old'))->toMatchArray(['rate' => '41.000000'])
        ->and($changes->get('attributes'))->toMatchArray(['rate' => '42.000000']);
});
