<?php

use Tests\Support\DesignSystem\DesignTokens;
use Tests\Support\DesignSystem\ThemeCss;

function parserFixtureTokens(): DesignTokens
{
    return DesignTokens::fromArray([
        'color' => [
            'primary' => ['light' => '#0e6470', 'dark' => '#5cc0cc'],
            'shadow-near' => ['light' => '#1a202714', 'dark' => '#00000066'],
        ],
        'statusTone' => ['red' => [
            'bg' => ['light' => '#ffd2d6', 'dark' => '#621d26'],
            'fg' => ['light' => '#622731', 'dark' => '#ffdfe0'],
        ]],
        'shadow' => ['1' => '0 1px 2px var(--color-shadow-near)'],
        'font' => ['sans' => '"IBM Plex Sans", sans-serif'],
        'text' => ['body' => ['font' => 'sans', 'size' => '14px', 'lineHeight' => '20px', 'weight' => 400]],
        'space' => ['1' => '4px'],
        'radius' => ['sm' => '4px'],
        'border' => ['default' => '1px'],
        'focus' => ['width' => '2px', 'offset' => '2px', 'color' => 'color.focus'],
        'layout' => ['sidebar' => '240px'],
    ]);
}

/**
 * @param  array<string, string>  $replacements
 */
function parserFixtureCss(array $replacements = [], string $explicitDarkPrimary = '#5cc0cc'): string
{
    $dark = <<<'CSS'
        color-scheme: dark;
        --color-primary: #5cc0cc;
        --color-status-tone-red-bg: #621d26;
        --color-status-tone-red-fg: #ffdfe0;
        --color-shadow-near: #00000066;
    CSS;

    $css = <<<CSS
    @font-face { font-family: "IBM Plex Sans"; src: url('../fonts/a.woff') format('woff'); font-weight: 400; }

    @theme static {
      --color-*: initial;
      --breakpoint-*: initial;
      --color-primary: #0E6470;
      --color-status-tone-red-bg: #ffd2d6;
      --color-status-tone-red-fg: #622731;
      --color-shadow-near: #1a202714;
      --shadow-1: 0  1px 2px var(--color-shadow-near);
      --font-sans: "IBM Plex Sans", sans-serif;
      --text-body: 14px;
      --text-body--line-height: 20px;
      --text-body--font-weight: 400;
      --spacing-1: 4px;
      --radius-sm: 4px;
      --breakpoint-md: 768px;
    }

    :root {
      --border-default: 1px;
      --focus-width: 2px;
      --focus-offset: 2px;
      --layout-sidebar: 240px;
      color-scheme: light;
    }

    @media (prefers-color-scheme: dark) {
      :root:not([data-theme="light"]) {
    {$dark}
      }
    }

    :root[data-theme="dark"] {
    DARK_BLOCK
    }

    @layer base {
      html { font-family: var(--font-sans); font-variant-numeric: tabular-nums; }
    }
    CSS;

    $explicitDark = str_replace('--color-primary: #5cc0cc;', "--color-primary: {$explicitDarkPrimary};", $dark);

    return strtr(str_replace('DARK_BLOCK', $explicitDark, $css), $replacements);
}

it('finds no mismatches when the stylesheet matches the export', function () {
    expect(ThemeCss::fromString(parserFixtureCss())->mismatches(parserFixtureTokens()))->toBe([]);
});

it('names a token whose dark value differs', function () {
    $css = parserFixtureCss(explicitDarkPrimary: '#123456');

    $mismatches = ThemeCss::fromString($css)->mismatches(parserFixtureTokens());

    expect($mismatches)->toHaveCount(1)
        ->and($mismatches[0])->toContain('color.primary (dark)');
});

it('names a variable without a token', function () {
    $css = parserFixtureCss(['--radius-sm: 4px;' => '--radius-sm: 4px; --color-foo: #000000;']);

    expect(implode("\n", ThemeCss::fromString($css)->mismatches(parserFixtureTokens())))->toContain('--color-foo');
});

it('names a token without a variable', function () {
    $css = parserFixtureCss(['--layout-sidebar: 240px;' => '']);

    expect(ThemeCss::fromString($css)->mismatches(parserFixtureTokens()))
        ->toBe(['layout.sidebar (light): no css variable --layout-sidebar']);
});

it('names a shadow redefined in a dark block', function () {
    $css = parserFixtureCss(['--color-shadow-near: #00000066;' => '--color-shadow-near: #00000066; --shadow-1: 0 1px 2px #000000;']);

    expect(ThemeCss::fromString($css)->mismatches(parserFixtureTokens()))->toBe([
        '--shadow-1 (dark): no token for css value 0 1px 2px #000000',
        '--shadow-1 (system dark): no token for css value 0 1px 2px #000000',
    ]);
});

it('reports a shadow exported for each theme as a mismatch', function () {
    $tokens = DesignTokens::fromArray([
        ...parserFixtureTokens()->toArray(),
        'shadow' => ['1' => ['light' => '0 1px 2px #1a202714', 'dark' => '0 1px 2px #00000066']],
    ]);

    expect(ThemeCss::fromString(parserFixtureCss())->mismatches($tokens))->toBe([
        'shadow.1 (light): css 0  1px 2px var(--color-shadow-near) ≠ export {"light":"0 1px 2px #1a202714","dark":"0 1px 2px #00000066"}',
    ]);
});

it('ignores variables inside comments', function () {
    $css = parserFixtureCss(['--radius-sm: 4px;' => '--radius-sm: 4px; /* --color-x: #000; */']);
    $theme = ThemeCss::fromString($css);

    expect($theme->lightVariables())->not->toHaveKey('--color-x')
        ->and($theme->mismatches(parserFixtureTokens()))->toBe([]);
});

it('reads the theme blocks', function () {
    $theme = ThemeCss::fromString(parserFixtureCss());

    expect($theme->lightVariables())->toMatchArray(['--color-primary' => '#0E6470', '--layout-sidebar' => '240px'])
        ->and($theme->lightVariables())->not->toHaveKey('--color-*')
        ->and($theme->darkVariables())->toBe($theme->systemDarkVariables())
        ->and($theme->darkVariables()['--color-primary'])->toBe('#5cc0cc');
});

it('reads rule declarations inside a layer', function () {
    expect(ThemeCss::fromString(parserFixtureCss())->ruleDeclarations('html'))
        ->toHaveKey('font-variant-numeric', 'tabular-nums');
});

it('lists only the blocks that define colours', function () {
    expect(ThemeCss::fromString(parserFixtureCss())->blocksDefiningColors())
        ->toBe(['@theme', ':root:not([data-theme="light"])', ':root[data-theme="dark"]']);
});
