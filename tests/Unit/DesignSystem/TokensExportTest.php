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

it('resolves colour and status tone references', function () {
    $tokens = DesignTokens::load();

    expect($tokens->resolve('color.primary', 'light'))->toBe($tokens->color('primary', 'light'))
        ->and($tokens->resolve('statusTone.red.bg', 'dark'))->toBe($tokens->statusTone('red', 'bg', 'dark'));
});

it('names an unknown reference', function () {
    DesignTokens::load()->resolve('color.nope', 'light');
})->throws(InvalidArgumentException::class, 'color.nope');
