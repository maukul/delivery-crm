<?php

namespace App\Support\Geo;

use App\Models\Geo\SettlementPostalCode;
use App\Rules\PostalCode;
use App\Support\Translations\Translations;

/**
 * Cleans the alternative names and postal codes of a settlement form and
 * decides which code is primary. Pure logic: SaveSettlement writes the result.
 */
final class SettlementParts
{
    /**
     * Alternative names to keep, in the order entered: trimmed, with the
     * typographic apostrophe, without empty values, without repeats in any
     * case and without the name of the settlement in any language.
     *
     * @param  list<string|null>  $input
     * @return list<string>
     */
    public static function aliases(array $input, Translations $name): array
    {
        $taken = array_map(fn (string $text): string => mb_strtolower(GeoText::normalize($text)), array_values($name->toArray()));
        $aliases = [];

        foreach ($input as $alias) {
            $alias = GeoText::normalize(trim((string) $alias, Translations::WHITESPACE));
            $key = mb_strtolower($alias);

            if ($alias === '' || in_array($key, $taken, true)) {
                continue;
            }

            $taken[] = $key;
            $aliases[] = $alias;
        }

        return $aliases;
    }

    /**
     * Postal codes to keep in the order they were added, exactly one of them
     * primary. Codes already saved keep their order and new ones follow. The
     * primary is a newly marked code, otherwise a marked code, otherwise the
     * former primary when it stays, otherwise the first code.
     *
     * @param  list<array{code: string|null, primary?: bool|string|int|null}>  $input
     * @param  iterable<SettlementPostalCode>  $current
     * @return list<array{code: string, primary: bool, position: int}>
     */
    public static function postalCodes(array $input, iterable $current): array
    {
        $saved = [];
        $formerPrimary = null;

        foreach ($current as $postalCode) {
            $saved[$postalCode->code] = $postalCode->position;

            if ($postalCode->is_primary) {
                $formerPrimary = $postalCode->code;
            }
        }

        $codes = [];
        $marked = [];

        foreach ($input as $index => $item) {
            $code = PostalCode::normalize((string) ($item['code'] ?? ''));

            if ($code === '' || array_key_exists($code, $codes)) {
                continue;
            }

            $codes[$code] = [$saved[$code] ?? PHP_INT_MAX, $index];

            if (filter_var($item['primary'] ?? false, FILTER_VALIDATE_BOOL)) {
                $marked[] = $code;
            }
        }

        asort($codes);
        $ordered = array_map('strval', array_keys($codes));
        $primary = self::primary($ordered, $marked, $formerPrimary);

        return array_map(fn (string $code, int $index): array => [
            'code' => $code,
            'primary' => $code === $primary,
            'position' => $index + 1,
        ], $ordered, array_keys($ordered));
    }

    /**
     * @param  list<string>  $codes
     * @param  list<string>  $marked
     */
    private static function primary(array $codes, array $marked, ?string $formerPrimary): ?string
    {
        foreach ($marked as $code) {
            if ($code !== $formerPrimary) {
                return $code;
            }
        }

        if ($marked !== []) {
            return $marked[0];
        }

        if ($formerPrimary !== null && in_array($formerPrimary, $codes, true)) {
            return $formerPrimary;
        }

        return $codes[0] ?? null;
    }
}
