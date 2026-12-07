<?php

use Tests\Support\DesignSystem\CieDeltaE2000;
use Tests\Support\DesignSystem\Wcag;

it('gives the maximum contrast for black on white', function () {
    expect(Wcag::contrast('#000000', '#ffffff'))->toEqualWithDelta(21.0, 0.0001);
});

it('matches the reference contrast for mid grey on white', function () {
    expect(Wcag::contrast('#777777', '#ffffff'))->toEqualWithDelta(4.48, 0.005);
});

it('does not depend on the order of the colours', function () {
    expect(Wcag::contrast('#ffffff', '#0e6470'))->toBe(Wcag::contrast('#0e6470', '#ffffff'));
});

it('rejects colours that are not opaque', function (string $color) {
    Wcag::contrast($color, '#ffffff');
})->with(['#14171a80', '#fff', 'red'])->throws(InvalidArgumentException::class);

it('matches the published CIEDE2000 test data', function (array $first, array $second, float $expected) {
    expect(CieDeltaE2000::betweenLab($first, $second))->toEqualWithDelta($expected, 0.0001);
})->with([
    'pair 1' => [[50.0, 2.6772, -79.7751], [50.0, 0.0, -82.7485], 2.0425],
    'pair 2' => [[50.0, 3.1571, -77.2803], [50.0, 0.0, -82.7485], 2.8615],
    'pair 7' => [[50.0, 0.0, 0.0], [50.0, -1.0, 2.0], 2.3669],
    'pair 13' => [[50.0, 2.49, -0.001], [50.0, -2.49, 0.0009], 7.1792],
    'pair 17' => [[50.0, 2.5, 0.0], [73.0, 25.0, -18.0], 27.1492],
    'pair 24' => [[50.0, 2.5, 0.0], [50.0, 3.1736, 0.5854], 1.0000],
    'pair 25' => [[60.2574, -34.0099, 36.2677], [60.4626, -34.1751, 39.4387], 1.2644],
]);

it('converts white to the lightest neutral', function () {
    [$lightness, $a, $b] = CieDeltaE2000::toLab('#ffffff');

    expect($lightness)->toEqualWithDelta(100.0, 0.01)
        ->and($a)->toEqualWithDelta(0.0, 0.01)
        ->and($b)->toEqualWithDelta(0.0, 0.01);
});

it('gives zero for the same colour', function () {
    expect(CieDeltaE2000::between('#0e6470', '#0e6470'))->toBe(0.0);
});
