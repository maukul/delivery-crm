<?php

use Tests\Support\DesignSystem\CieDeltaE2000;
use Tests\Support\DesignSystem\DesignTokens;
use Tests\Support\DesignSystem\Wcag;

/**
 * The export is read by path: datasets are built before the application boots.
 */
function statusToneTokens(): DesignTokens
{
    return DesignTokens::load(dirname(__DIR__, 3).'/resources/css/design-system/tokens.json');
}

dataset('status tones per theme', function (): Generator {
    foreach (statusToneTokens()->statusToneNames() as $tone) {
        foreach (['light', 'dark'] as $theme) {
            yield "{$tone} ({$theme})" => [$tone, $theme];
        }
    }
});

dataset('status tone pairs per theme', function (): Generator {
    $tones = statusToneTokens()->statusToneNames();

    foreach ($tones as $index => $first) {
        foreach (array_slice($tones, $index + 1) as $second) {
            foreach (['light', 'dark'] as $theme) {
                yield "{$first} and {$second} ({$theme})" => [$first, $second, $theme];
            }
        }
    }
});

it('has at least eight status tones', function () {
    expect(count(statusToneTokens()->statusToneNames()))->toBeGreaterThanOrEqual(8);
});

it('keeps status tone text readable on its background', function (string $tone, string $theme) {
    $tokens = statusToneTokens();
    $ratio = Wcag::contrast($tokens->statusTone($tone, 'fg', $theme), $tokens->statusTone($tone, 'bg', $theme));

    expect($ratio)->toBeGreaterThanOrEqual(4.5, sprintf('%s (%s): %.2f < 4.5', $tone, $theme, $ratio));
})->with('status tones per theme');

it('keeps status tone backgrounds distinct', function (string $first, string $second, string $theme) {
    $tokens = statusToneTokens();
    $difference = CieDeltaE2000::between(
        $tokens->statusTone($first, 'bg', $theme),
        $tokens->statusTone($second, 'bg', $theme),
    );

    expect($difference)->toBeGreaterThanOrEqual(
        15.0,
        sprintf('%s and %s (%s): delta E %.2f < 15', $first, $second, $theme, $difference),
    );
})->with('status tone pairs per theme');
