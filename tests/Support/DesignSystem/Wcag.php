<?php

namespace Tests\Support\DesignSystem;

use InvalidArgumentException;

/**
 * Relative luminance and contrast ratio as defined by WCAG 2.2.
 */
final class Wcag
{
    /**
     * Contrast ratio of two opaque `#rrggbb` colours, from 1 to 21.
     *
     * @throws InvalidArgumentException when a colour is not opaque `#rrggbb`
     */
    public static function contrast(string $foreground, string $background): float
    {
        $lighter = max(self::luminance($foreground), self::luminance($background));
        $darker = min(self::luminance($foreground), self::luminance($background));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * Relative luminance of an opaque `#rrggbb` colour.
     */
    public static function luminance(string $color): float
    {
        [$red, $green, $blue] = array_map(
            fn (int $channel): float => self::linearize($channel / 255),
            self::channels($color),
        );

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    /**
     * @return array{int, int, int}
     */
    public static function channels(string $color): array
    {
        if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $color, $matches) !== 1) {
            throw new InvalidArgumentException("Expected an opaque #rrggbb colour, got [{$color}].");
        }

        return [hexdec($matches[1]), hexdec($matches[2]), hexdec($matches[3])];
    }

    private static function linearize(float $channel): float
    {
        return $channel <= 0.04045
            ? $channel / 12.92
            : (($channel + 0.055) / 1.055) ** 2.4;
    }
}
