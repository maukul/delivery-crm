<?php

use Tests\Support\DesignSystem\DesignTokens;

/**
 * Colour roles the admin interface relies on.
 */
const DESIGN_TOKEN_ROLES = [
    'page', 'surface', 'surface-raised',
    'text', 'text-muted', 'text-on-primary',
    'border', 'border-field',
    'primary', 'primary-hover', 'primary-active',
    'secondary', 'secondary-hover',
    'danger', 'danger-hover',
    'focus', 'row-selected', 'nav-active', 'disabled',
    'success-bg', 'success-border', 'success-text',
    'warning-bg', 'warning-border', 'warning-text',
    'error-bg', 'error-border', 'error-text',
    'info-bg', 'info-border', 'info-text',
];

it('defines every colour role', function () {
    expect(DesignTokens::load()->missingRoles(DESIGN_TOKEN_ROLES))->toBe([]);
});

it('gives every colour a light and a dark value in hex', function () {
    expect(DesignTokens::load()->invalidColors())->toBe([]);
});

it('reports a colour without a dark value', function () {
    $tokens = DesignTokens::fromArray([
        'color' => ['primary' => ['light' => '#0e6470'], 'focus' => ['light' => '#000000', 'dark' => '#ffffff']],
    ]);

    expect($tokens->invalidColors())->toContain('primary (dark)');
});

it('reports a colour in the wrong format', function () {
    $tokens = DesignTokens::fromArray([
        'color' => ['primary' => ['light' => '#0e6470', 'dark' => 'teal']],
    ]);

    expect($tokens->invalidColors())->toBe(['primary (dark)']);
});

it('reports a missing role', function () {
    $tokens = DesignTokens::fromArray(['color' => ['primary' => ['light' => '#0e6470', 'dark' => '#5cc0cc']]]);

    expect($tokens->missingRoles(['primary', 'focus']))->toBe(['focus']);
});

it('builds every shadow from colour tokens', function () {
    expect(DesignTokens::load()->invalidShadows())->toBe([]);
});

it('reports a shadow with a colour of its own', function () {
    $tokens = DesignTokens::fromArray([
        'color' => ['shadow-near' => ['light' => '#1a202714', 'dark' => '#00000066']],
        'shadow' => [
            '1' => '0 1px 2px var(--color-shadow-near), 0 2px 4px #1a2027',
            '2' => '0 2px 4px var(--color-shadow-missing)',
            '3' => ['light' => '0 1px 2px #1a202714', 'dark' => '0 1px 2px #00000066'],
        ],
    ]);

    expect($tokens->invalidShadows())->toBe([
        'shadow.1: #1a2027',
        'shadow.2: unknown colour token shadow-missing',
        'shadow.3: one value for both themes expected',
    ]);
});

it('reports each mistake of a shadow precisely', function (string $shadow, array $lines) {
    $tokens = DesignTokens::fromArray([
        'color' => ['shadow-near' => ['light' => '#1a202714', 'dark' => '#00000066']],
        'shadow' => ['1' => $shadow],
    ]);

    expect($tokens->invalidShadows())->toBe($lines);
})->with([
    'named colour' => ['0 1px 2px black', ['shadow.1: black', 'shadow.1: no colour token']],
    'named colour next to a token' => ['0 1px 2px var(--color-shadow-near), 0 2px 4px navy', ['shadow.1: navy']],
    'colour function' => ['inset 0 1px 2px rgb(0 0 0 / 10%)', ['shadow.1: rgb(0 0 0 / 10%)', 'shadow.1: no colour token']],
    'fallback colour' => ['0 1px 2px var(--color-shadow-near, #000)', ['shadow.1: fallback #000 in var(--color-shadow-near)']],
    'fallback of an unknown token' => ['0 1px 2px var(--color-x, #000)', ['shadow.1: fallback #000 in var(--color-x)', 'shadow.1: unknown colour token x']],
    'lengths, inset and a token' => ['inset 0 -1px 0.5px var(--color-shadow-near)', []],
]);

it('resolves colour and status tone references', function () {
    $tokens = DesignTokens::load();

    expect($tokens->resolve('color.primary', 'light'))->toBe($tokens->color('primary', 'light'))
        ->and($tokens->resolve('statusTone.red.bg', 'dark'))->toBe($tokens->statusTone('red', 'bg', 'dark'));
});

it('names an unknown reference', function () {
    DesignTokens::load()->resolve('color.nope', 'light');
})->throws(InvalidArgumentException::class, 'color.nope');
