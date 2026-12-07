<?php

use Tests\Support\DesignSystem\DesignTokens;
use Tests\Support\DesignSystem\ThemeCss;

function appThemeCss(): ThemeCss
{
    return ThemeCss::fromFile(resource_path('css/design-system/theme.css'));
}

it('matches the token export', function () {
    expect(appThemeCss()->mismatches(DesignTokens::load()))->toBe([]);
});

it('takes the breakpoints from the layout tokens', function () {
    $layout = DesignTokens::load()->toArray()['layout'];

    expect(appThemeCss()->lightVariables())
        ->toHaveKey('--breakpoint-md', $layout['screen-md'])
        ->toHaveKey('--breakpoint-lg', $layout['screen-lg']);
});

it('defines the same dark theme for the explicit choice and the system preference', function () {
    $theme = appThemeCss();
    $tokens = DesignTokens::load();

    $expected = [];
    foreach ($tokens->colorNames() as $name) {
        $expected["--color-{$name}"] = $tokens->color($name, 'dark');
    }
    foreach ($tokens->statusToneNames() as $tone) {
        foreach (['bg', 'fg'] as $part) {
            $expected["--color-status-tone-{$tone}-{$part}"] = $tokens->statusTone($tone, $part, 'dark');
        }
    }

    $darkColors = array_filter($theme->darkVariables(), fn (string $name): bool => str_starts_with($name, '--color-'), ARRAY_FILTER_USE_KEY);

    ksort($expected);
    ksort($darkColors);

    expect($darkColors)->toBe($expected)
        ->and($theme->systemDarkVariables())->toBe($theme->darkVariables());
});

it('sets colours only in the theme and the two dark blocks', function () {
    expect(appThemeCss()->blocksDefiningColors())->toEqualCanonicalizing([
        '@theme',
        ':root[data-theme="dark"]',
        ':root:not([data-theme="light"])',
    ]);
});

it('loads the theme after tailwind', function () {
    $appCss = (string) preg_replace('~/\*.*?\*/~s', '', (string) file_get_contents(resource_path('css/app.css')));
    $tailwind = strpos($appCss, "@import 'tailwindcss'");
    $theme = strpos($appCss, "@import './design-system/theme.css'");

    expect($tailwind)->not->toBeFalse()
        ->and($theme)->not->toBeFalse()
        ->and($tailwind)->toBeLessThan($theme);
});

it('uses tabular digits across the page', function () {
    expect(appThemeCss()->ruleDeclarations('html'))->toHaveKey('font-variant-numeric', 'tabular-nums');
});
