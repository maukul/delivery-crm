<?php

namespace App\Support\Translations;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Migration helper for jsonb columns that hold content translations.
 *
 * `add()` declares the column inside Schema::create(); `constrain()` runs
 * afterwards and adds the database check plus, for searchable columns, a
 * sort and a trigram index for every content locale.
 */
final class TranslationsColumn
{
    /**
     * PostgreSQL truncates identifiers longer than this many bytes.
     */
    private const MAX_IDENTIFIER_LENGTH = 63;

    private const HASH_LENGTH = 8;

    /**
     * The collation used to sort translated text.
     */
    public const COLLATION = 'uk-x-icu';

    public static function add(Blueprint $table, string $column, bool $nullable = false): ColumnDefinition
    {
        return $table->jsonb($column)->nullable($nullable);
    }

    /**
     * Add the translations check and, when searchable, per-locale indexes.
     *
     * @param  list<string>  $required
     */
    public static function constrain(string $table, string $column, array $required = ['uk'], bool $searchable = true): void
    {
        self::assertIdentifier($table);
        self::assertIdentifier($column);
        $required = self::requiredLocales($required);
        $locales = implode(', ', array_map(fn (string $locale): string => "'{$locale}'", $required));
        $check = "is_translations({$column}, ARRAY[{$locales}])";

        if (self::isNullable($table, $column)) {
            $check = "{$column} IS NULL OR {$check}";
        }

        $constraint = self::identifier("{$table}_{$column}_translations_check");
        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$constraint} CHECK ({$check})");

        if (! $searchable) {
            return;
        }

        foreach (self::locales() as $locale) {
            $sort = self::indexName($table, $column, $locale, 'sort');
            $trgm = self::indexName($table, $column, $locale, 'trgm');

            DB::statement("CREATE INDEX {$sort} ON {$table} ((".self::sortExpression($column, $locale).'))');
            DB::statement("CREATE INDEX {$trgm} ON {$table} USING gin ((".self::searchExpression($column, $locale).') gin_trgm_ops)');
        }
    }

    /**
     * The expression the sort index is built on: the locale's text, or `uk`.
     */
    public static function sortExpression(string $column, string $locale): string
    {
        self::assertIdentifier($column);

        $text = $locale === 'uk'
            ? "({$column}->>'uk')"
            : "COALESCE({$column}->>'{$locale}', {$column}->>'uk')";

        return "{$text} COLLATE \"".self::COLLATION.'"';
    }

    /**
     * The expression the trigram index is built on.
     */
    public static function searchExpression(string $column, string $locale): string
    {
        self::assertIdentifier($column);

        return "lower({$column}->>'{$locale}')";
    }

    /**
     * Build an index name, shortened with a hash when it is too long.
     */
    public static function indexName(string $table, string $column, string $locale, string $kind): string
    {
        return self::identifier("{$table}_{$column}_{$locale}_{$kind}");
    }

    /**
     * Allow only plain or table-qualified identifiers in raw SQL.
     *
     * @throws InvalidArgumentException
     */
    private static function assertIdentifier(string $name): void
    {
        if (preg_match('/^[a-z_][a-z0-9_]*(\.[a-z_][a-z0-9_]*)?$/i', $name) !== 1) {
            throw new InvalidArgumentException("Invalid column or table name [{$name}].");
        }
    }

    private static function identifier(string $name): string
    {
        if (strlen($name) <= self::MAX_IDENTIFIER_LENGTH) {
            return $name;
        }

        $hash = substr(md5($name), 0, self::HASH_LENGTH);

        return substr($name, 0, self::MAX_IDENTIFIER_LENGTH - self::HASH_LENGTH - 1).'_'.$hash;
    }

    /**
     * @param  list<string>  $required
     * @return list<string>
     */
    private static function requiredLocales(array $required): array
    {
        $required = array_values(array_unique(['uk', ...$required]));
        $unknown = array_diff($required, self::locales());

        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown content locales: '.implode(', ', $unknown));
        }

        return $required;
    }

    /**
     * @return list<string>
     */
    private static function locales(): array
    {
        return config('app.locales');
    }

    private static function isNullable(string $table, string $column): bool
    {
        foreach (Schema::getColumns($table) as $definition) {
            if ($definition['name'] === $column) {
                return $definition['nullable'];
            }
        }

        throw new InvalidArgumentException("Column {$table}.{$column} does not exist.");
    }
}
