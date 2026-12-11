<?php

namespace App\Support\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Migration helper for tables whose records go to the trash before removal.
 *
 * `add()` declares the deletion mark inside Schema::create(); `constrain()`,
 * `uniqueWhileActive()` and `uniqueExpressionWhileActive()` run afterwards
 * and add partial indexes.
 */
final class TrashColumns
{
    public static function add(Blueprint $table): ColumnDefinition
    {
        return $table->softDeletesTz();
    }

    /**
     * Index the trash listing: newest deletions first, by id on ties.
     */
    public static function constrain(string $table): void
    {
        Identifier::assertValid($table);

        $index = self::indexName($table, ['deleted_at'], 'trash');

        DB::statement("CREATE INDEX {$index} ON {$table} (deleted_at DESC, id DESC) WHERE deleted_at IS NOT NULL");
    }

    /**
     * Keep the columns unique among active records only, so a record in the
     * trash does not block a new one with the same value.
     *
     * @param  list<string>  $columns
     */
    public static function uniqueWhileActive(string $table, array $columns): void
    {
        Identifier::assertValid($table);

        if ($columns === []) {
            throw new InvalidArgumentException('At least one column is required.');
        }

        foreach ($columns as $column) {
            Identifier::assertValid($column);
        }

        $index = self::indexName($table, $columns, 'active_unique');
        $list = implode(', ', $columns);

        DB::statement("CREATE UNIQUE INDEX {$index} ON {$table} ({$list}) WHERE deleted_at IS NULL");
    }

    /**
     * Keep expressions unique among active records only, such as a name
     * compared without case: `lower(name->>'uk')`.
     *
     * Expressions are a plain column, `lower(column)` or
     * `lower(column->>'locale')`. The extra condition joins
     * `column IS NULL` and `column IS NOT NULL` with AND. With
     * `$nullsNotDistinct` empty values count as equal to each other.
     *
     * @param  list<string>  $expressions
     *
     * @throws InvalidArgumentException
     */
    public static function uniqueExpressionWhileActive(string $table, array $expressions, ?string $where = null, bool $nullsNotDistinct = false): void
    {
        Identifier::assertValid($table);

        if ($expressions === []) {
            throw new InvalidArgumentException('At least one expression is required.');
        }

        $names = array_map(self::expressionName(...), $expressions);
        $condition = 'deleted_at IS NULL';

        if ($where !== null) {
            self::assertCondition($where);
            $condition .= " AND {$where}";
        }

        $index = self::indexName($table, $names, 'active_unique');
        $list = implode(', ', $expressions);
        $nulls = $nullsNotDistinct ? ' NULLS NOT DISTINCT' : '';

        DB::statement("CREATE UNIQUE INDEX {$index} ON {$table} ({$list}){$nulls} WHERE {$condition}");
    }

    /**
     * @param  list<string>  $columns
     */
    public static function indexName(string $table, array $columns, string $kind): string
    {
        return Identifier::fit($table.'_'.implode('_', $columns).'_'.$kind);
    }

    /**
     * The part of an index name for an allowed expression: `name_uk` for
     * `lower(name->>'uk')`.
     *
     * @throws InvalidArgumentException
     */
    private static function expressionName(string $expression): string
    {
        if (preg_match('/^(?:lower\((?<lowered>[a-z_][a-z0-9_]*)(?:->>\'(?<locale>[a-z]{2})\')?\)|(?<column>[a-z_][a-z0-9_]*))$/', $expression, $match) !== 1) {
            throw new InvalidArgumentException("Unsupported index expression [{$expression}].");
        }

        if (($match['column'] ?? '') !== '') {
            return $match['column'];
        }

        return ($match['locale'] ?? '') !== '' ? "{$match['lowered']}_{$match['locale']}" : $match['lowered'];
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function assertCondition(string $condition): void
    {
        foreach (explode(' AND ', $condition) as $part) {
            if (preg_match('/^[a-z_][a-z0-9_]* IS (NOT )?NULL$/', $part) !== 1) {
                throw new InvalidArgumentException("Unsupported index condition [{$condition}].");
            }
        }
    }
}
