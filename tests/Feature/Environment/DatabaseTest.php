<?php

use Illuminate\Support\Facades\DB;

it('runs tests on postgresql 17 or newer', function () {
    expect(DB::connection()->getDriverName())->toBe('pgsql');

    $version = (int) DB::selectOne('show server_version_num')->server_version_num;

    expect($version)->toBeGreaterThanOrEqual(170000);
});

it('keeps the database session in utc', function () {
    expect(DB::selectOne('show timezone')->TimeZone)->toBe('UTC');
});
