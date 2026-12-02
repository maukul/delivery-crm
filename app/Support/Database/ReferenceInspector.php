<?php

namespace App\Support\Database;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Finds records that refer to a model through foreign keys.
 *
 * Every foreign key counts, whatever its delete rule, and so do referring
 * records in the trash. Polymorphic links have no foreign keys; models
 * report them on their own.
 */
class ReferenceInspector
{
    /**
     * Foreign keys per referenced table, read once per process.
     *
     * @var array<string, list<array{table: string, columns: array<string, string>}>>
     */
    private array $foreignKeys = [];

    /**
     * How many records of each table refer to the model; tables without
     * references are left out.
     *
     * @return array<string, int>
     */
    public function references(Model $model): array
    {
        $counts = [];

        foreach ($this->foreignKeysTo($model->getTable()) as $foreignKey) {
            $query = DB::table($foreignKey['table']);

            foreach ($foreignKey['columns'] as $column => $referenced) {
                $query->where($column, $model->getAttribute($referenced));
            }

            $count = $query->count();

            if ($count > 0) {
                $counts[$foreignKey['table']] = ($counts[$foreignKey['table']] ?? 0) + $count;
            }
        }

        return $counts;
    }

    /**
     * Foreign keys of the current schema that point to the table, each with
     * its referring table and a map of referring to referenced columns.
     *
     * @return list<array{table: string, columns: array<string, string>}>
     */
    public function foreignKeysTo(string $table): array
    {
        return $this->foreignKeys[$table] ??= $this->readForeignKeys($table);
    }

    /**
     * @return list<array{table: string, columns: array<string, string>}>
     */
    private function readForeignKeys(string $table): array
    {
        $rows = DB::select(<<<'SQL'
            select c.oid as id, source.relname as table, a.attname as column, ra.attname as referenced
            from pg_constraint c
            join pg_class source on source.oid = c.conrelid
            join pg_class target on target.oid = c.confrelid
            join pg_namespace n on n.oid = target.relnamespace
            cross join lateral unnest(c.conkey, c.confkey) with ordinality as k(attnum, refnum, position)
            join pg_attribute a on a.attrelid = c.conrelid and a.attnum = k.attnum
            join pg_attribute ra on ra.attrelid = c.confrelid and ra.attnum = k.refnum
            where c.contype = 'f' and target.relname = ? and n.nspname = current_schema()
            order by source.relname, c.conname, k.position
            SQL, [$table]);

        $foreignKeys = [];

        foreach ($rows as $row) {
            $foreignKeys[$row->id]['table'] = $row->table;
            $foreignKeys[$row->id]['columns'][$row->column] = $row->referenced;
        }

        return array_values($foreignKeys);
    }
}
