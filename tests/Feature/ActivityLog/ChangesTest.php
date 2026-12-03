<?php

use App\Models\Activity;
use Tests\Fixtures\Models\Country;

it('logs a field change with time, system author and both values', function () {
    $country = Country::factory()->create(['code' => 'UA']);

    $country->update(['code' => 'PL']);

    $updates = Activity::query()->where('event', 'updated')->get();

    expect($updates)->toHaveCount(1);

    $activity = $updates->first();

    expect($activity->subject_type)->toBe($country->getMorphClass())
        ->and($activity->subject_id)->toBe($country->getKey())
        ->and($activity->created_at)->not->toBeNull()
        ->and($activity->causer_type)->toBeNull()
        ->and($activity->causer_id)->toBeNull()
        ->and($activity->attribute_changes->get('old'))->toBe(['code' => 'UA'])
        ->and($activity->attribute_changes->get('attributes'))->toBe(['code' => 'PL']);
});

it('logs nothing when a record is saved without changes', function () {
    $country = Country::factory()->create();

    $country->save();
    Country::query()->findOrFail($country->getKey())->save();

    expect(Activity::query()->where('event', 'updated')->count())->toBe(0);
});

it('logs nothing when translations are set again in another key order', function () {
    $country = Country::factory()->create();

    $country->update(['name' => array_reverse($country->name->toArray(), preserve_keys: true)]);

    expect(Activity::query()->where('event', 'updated')->count())->toBe(0);
});
