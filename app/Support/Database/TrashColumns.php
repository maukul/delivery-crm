<?php

namespace App\Support\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Migration helper for tables whose records go to the trash before removal.
 *
 * `add()` declares the deletion mark inside Schema::create(); `constrain()`
 * and `uniqueWhileActive()` run afterwards and add partial indexes.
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
     * @param  list<string>  $columns
     */
    public static function indexName(string $table, array $columns, string $kind): string
    {
        return Identifier::fit($table.'_'.implode('_', $columns).'_'.$kind);
    }
}
