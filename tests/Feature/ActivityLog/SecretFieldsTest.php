<?php

use App\Models\Activity;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Models\Country;

it('keeps secret field values out of the log', function () {
    $country = Country::factory()->create(['secret_note' => 'first-secret-value']);

    $country->update(['secret_note' => 'second-secret-value']);
    $country->update(['secret_note' => 'third-secret-value', 'code' => 'ZZ']);

    $logged = DB::table('activity_log')->get()->toJson();

    expect($logged)->not->toContain('secret-value')
        ->and($logged)->not->toContain('secret_note')
        ->and(Activity::query()->where('event', 'updated')->count())->toBe(1);
});
