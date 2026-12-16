<?php

namespace App\Support\Geo;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A list filter by a parent record chosen in a lookup, such as
 * `filter[country]=<id>`.
 *
 * A value that is not a whole number names no record, so the list is empty,
 * as with a parent that does not exist.
 */
final class ParentFilter
{
    /**
     * Keep the records of the parent. The column may go through a relation,
     * as `region.country_id` for the country of a district.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, ?string $value, string $column): Builder
    {
        if ($value === null) {
            return $query;
        }

        $id = self::id($value);

        if ($id === null) {
            return $query->whereRaw('false');
        }

        if (str_contains($column, '.')) {
            [$relation, $column] = explode('.', $column, 2);

            return $query->whereHas($relation, fn (Builder $parent) => $parent->where($parent->qualifyColumn($column), $id));
        }

        return $query->where($query->qualifyColumn($column), $id);
    }

    /**
     * The chosen parent as the lookup shows it, so the filter keeps its
     * label after a reload; null when nothing or no record is chosen.
     *
     * @param  string  $kind  one of Lookup::KINDS
     * @return array{id: int, label: string, trashed: bool}|null
     */
    public static function value(string $kind, ?string $value): ?array
    {
        $id = $value === null ? null : self::id($value);

        return $id === null ? null : Lookup::show($kind, $id);
    }

    /**
     * The address of the suggestions of a kind.
     *
     * @param  string  $kind  one of Lookup::KINDS
     */
    public static function lookupUrl(string $kind): string
    {
        return route('admin.geo.lookup.search', ['kind' => $kind]);
    }

    private static function id(string $value): ?int
    {
        return ctype_digit($value) ? (int) $value : null;
    }
}
