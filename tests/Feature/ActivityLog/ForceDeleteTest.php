<?php

use App\Models\Activity;
use Tests\Fixtures\Models\Country;

it('logs a force delete once and keeps the earlier entries', function () {
    $country = Country::factory()->create(['code' => 'UA']);
    $country->update(['code' => 'PL']);
    $country->delete();

    $country->forceDelete();

    $activities = Activity::query()->orderBy('id')->get();

    expect(Country::withTrashed()->find($country->getKey()))->toBeNull()
        ->and($activities->pluck('event')->all())->toBe(['created', 'updated', 'deleted', 'force-deleted'])
        ->and($activities->pluck('subject_id')->unique()->all())->toBe([$country->getKey()]);
});
