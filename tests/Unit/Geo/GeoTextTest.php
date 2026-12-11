<?php

use App\Support\Geo\GeoText;

it('turns every apostrophe into the typographic one', function (string $input) {
    expect(GeoText::normalize($input))->toBe('Прип’ять');
})->with([
    'typewriter' => ["Прип'ять"],
    'modifier letter' => ['Припʼять'],
    'typographic' => ['Прип’ять'],
]);
