<?php

use App\Models\Activity;
use Tests\Fixtures\Models\Country;

it('logs one entry for each of create, move to trash and restore', function () {
    $country = Country::factory()->create();

    $country->delete();
    $country->restore();

    $activities = Activity::query()->orderBy('id')->get();

    expect($activities->pluck('event')->all())->toBe(['created', 'deleted', 'restored'])
        ->and($activities->pluck('subject_id')->unique()->all())->toBe([$country->getKey()])
        ->and($activities->pluck('causer_id')->filter()->all())->toBe([]);
});
