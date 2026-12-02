<?php

namespace App\Support\Database;

use InvalidArgumentException;

/**
 * Guards and shortens SQL identifiers that migration helpers put into raw SQL.
 */
final class Identifier
{
    /**
     * PostgreSQL truncates identifiers longer than this many bytes.
     */
    private const MAX_LENGTH = 63;

    private const HASH_LENGTH = 8;

    /**
     * Allow only plain or table-qualified identifiers in raw SQL.
     *
     * @throws InvalidArgumentException
     */
    public static function assertValid(string $name): void
    {
        if (preg_match('/^[a-z_][a-z0-9_]*(\.[a-z_][a-z0-9_]*)?$/i', $name) !== 1) {
            throw new InvalidArgumentException("Invalid column or table name [{$name}].");
        }
    }

    /**
     * Shorten a name the database would truncate, keeping it unique with a hash.
     */
    public static function fit(string $name): string
    {
        if (strlen($name) <= self::MAX_LENGTH) {
            return $name;
        }

        $hash = substr(md5($name), 0, self::HASH_LENGTH);

        return substr($name, 0, self::MAX_LENGTH - self::HASH_LENGTH - 1).'_'.$hash;
    }
}
