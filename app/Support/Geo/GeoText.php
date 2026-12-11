<?php

namespace App\Support\Geo;

/**
 * Brings geographic names to one form, so that «Прип'ять», «Припʼять» and
 * «Прип’ять» are the same name in search and uniqueness checks.
 */
final class GeoText
{
    /**
     * The typewriter apostrophe and the modifier letter apostrophe.
     */
    private const APOSTROPHES = ["'", 'ʼ'];

    /**
     * The typographic apostrophe every name keeps.
     */
    public const APOSTROPHE = '’';

    public static function normalize(string $text): string
    {
        return str_replace(self::APOSTROPHES, self::APOSTROPHE, $text);
    }
}
