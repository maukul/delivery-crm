<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Database-level checks for translation columns.
 *
 * Statements run unprepared because the `?&` operator would be read as a
 * binding placeholder. Functions use CREATE OR REPLACE since migrate:fresh
 * drops tables but keeps functions. The whitespace set matches the one the
 * application trims: space, \t, \n, \r, \v (\x0B) and \f.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE EXTENSION IF NOT EXISTS pg_trgm;

            CREATE OR REPLACE FUNCTION supported_locales() RETURNS text[]
                LANGUAGE sql IMMUTABLE PARALLEL SAFE
                AS $$ SELECT ARRAY['uk', 'ru', 'en'] $$;

            CREATE OR REPLACE FUNCTION is_translations(value jsonb, required text[] DEFAULT ARRAY['uk'])
                RETURNS boolean LANGUAGE sql IMMUTABLE PARALLEL SAFE AS $$
                SELECT CASE WHEN jsonb_typeof(value) = 'object' THEN
                    value ?& required
                    AND NOT EXISTS (
                        SELECT 1 FROM jsonb_each(value) AS e
                        WHERE NOT (e.key = ANY (supported_locales()))
                            OR jsonb_typeof(e.value) <> 'string'
                            OR btrim(e.value #>> '{}', E' \t\n\r\x0B\f') = ''
                    )
                ELSE false END
            $$;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP FUNCTION IF EXISTS is_translations(jsonb, text[]);
            DROP FUNCTION IF EXISTS supported_locales();
            SQL);
    }
};
