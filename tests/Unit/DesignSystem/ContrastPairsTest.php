<?php

use Tests\Support\DesignSystem\DesignTokens;
use Tests\Support\DesignSystem\Wcag;

/**
 * The export is read by path: datasets are built before the application boots.
 */
function contrastPairTokens(): DesignTokens
{
    return DesignTokens::load(dirname(__DIR__, 3).'/resources/css/design-system/tokens.json');
}

dataset('contrast pairs per theme', function (): Generator {
    foreach (contrastPairTokens()->contrastPairs() as $pair) {
        foreach (['light', 'dark'] as $theme) {
            yield "{$pair['fg']} on {$pair['bg']} ({$theme})" => [$pair['fg'], $pair['bg'], $pair['min'], $theme];
        }
    }
});

it('points every pair at existing tokens', function () {
    $tokens = contrastPairTokens();
    $unknown = [];

    foreach ($tokens->contrastPairs() as $pair) {
        foreach ([$pair['fg'], $pair['bg']] as $reference) {
            foreach (['light', 'dark'] as $theme) {
                try {
                    $tokens->resolve($reference, $theme);
                } catch (InvalidArgumentException) {
                    $unknown[] = "{$reference} ({$theme})";
                }
            }
        }
    }

    expect($unknown)->toBe([]);
});

it('only uses the WCAG thresholds 3 and 4.5', function () {
    $minimums = array_unique(array_column(contrastPairTokens()->contrastPairs(), 'min'));

    expect(array_diff($minimums, [3.0, 4.5]))->toBe([]);
});

it('meets the minimum contrast', function (string $foreground, string $background, float $minimum, string $theme) {
    $tokens = contrastPairTokens();
    $ratio = Wcag::contrast($tokens->resolve($foreground, $theme), $tokens->resolve($background, $theme));

    expect($ratio)->toBeGreaterThanOrEqual(
        $minimum,
        sprintf('%s on %s (%s): %.2f < %s', $foreground, $background, $theme, $ratio, $minimum),
    );
})->with('contrast pairs per theme');

it('checks every text colour as a foreground', function () {
    $tokens = contrastPairTokens();
    $foregrounds = array_column($tokens->contrastPairs(), 'fg');

    $textColors = array_filter(
        $tokens->colorNames(),
        fn (string $name): bool => str_starts_with($name, 'text')
            || str_ends_with($name, '-text')
            || str_starts_with($name, 'link'),
    );

    $unchecked = array_values(array_filter(
        $textColors,
        fn (string $name): bool => ! in_array("color.{$name}", $foregrounds, true),
    ));

    expect($textColors)->toContain('nav-active-text')
        ->and($unchecked)->toBe([]);
});

it('checks the focus ring against the page and the surface', function (string $background) {
    $pair = collect(contrastPairTokens()->contrastPairs())
        ->first(fn (array $pair): bool => $pair['fg'] === 'color.focus' && $pair['bg'] === "color.{$background}");

    expect($pair)->not->toBeNull()
        ->and($pair['min'])->toBe(3.0);
})->with(['page', 'surface']);
