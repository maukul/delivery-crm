<?php

use Illuminate\Support\Facades\DB;

it('keeps database locales in sync with the configuration', function () {
    $row = DB::selectOne('select array_to_json(supported_locales()) as locales');

    expect(json_decode($row->locales, true))->toBe(config('app.locales'));
});
