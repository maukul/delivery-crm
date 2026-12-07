<?php

use Tests\Support\DesignSystem\WoffFont;

/**
 * Characters the interface must render: Ukrainian and Russian letters, Latin,
 * digits, currency and typographic signs.
 */
const REQUIRED_FONT_CHARACTERS = 'ҐґЄєІіЇїЁёЫыЭэЪъ AaZz 0123456789 ₴$€№«»—'."\u{00A0}";

dataset('interface fonts', [
    'IBMPlexSans-Regular.woff',
    'IBMPlexSans-Medium.woff',
    'IBMPlexSans-SemiBold.woff',
    'IBMPlexMono-Regular.woff',
]);

function interfaceFont(string $file): WoffFont
{
    return WoffFont::fromFile(resource_path("fonts/{$file}"));
}

it('reads the font tables', function (string $file) {
    $font = interfaceFont($file);

    expect($font->headMagicNumber())->toBe(0x5F0F3CF5)
        ->and($font->glyphCount())->toBeGreaterThan(0)
        ->and($font->advanceWidth('A'))->toBeGreaterThan(0)
        ->and($font->hasGlyph(0x4E2D))->toBeFalse();
})->with('interface fonts');

it('has a glyph for every required character', function (string $file) {
    $font = interfaceFont($file);

    $missing = array_values(array_filter(
        mb_str_split(REQUIRED_FONT_CHARACTERS),
        fn (string $character): bool => ! $font->hasGlyph(mb_ord($character)),
    ));

    expect($missing)->toBe([], sprintf(
        '%s has no glyph for: %s',
        $file,
        implode(', ', array_map(fn (string $character): string => sprintf('U+%04X', mb_ord($character)), $missing)),
    ));
})->with('interface fonts');

it('gives all digits the same width', function (string $file) {
    $font = interfaceFont($file);

    $widths = array_map(fn (string $digit): int => $font->advanceWidth($digit), str_split('0123456789'));

    expect(array_unique($widths))->toHaveCount(1);
})->with('interface fonts');
