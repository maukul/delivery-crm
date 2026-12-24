<?php

namespace App\Support\Translations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Search by a translations column in the interface locale, and counts of
 * records that match only in other locales.
 *
 * Expressions match the indexes TranslationsColumn creates.
 */
final class TranslationSearch
{
    /**
     * Queries shorter than this, after trimming, do not filter.
     */
    public const MIN_TERM_LENGTH = 3;

    /**
     * Up to this many matches are found first and sorted after; see paginate().
     */
    public const SORT_AFTER_UP_TO = 50_000;

    /**
     * Limit the query to records whose text in the locale contains the term.
     * A term shorter than `$minLength` leaves the query as it is; lookups
     * that suggest values as the user types pass a lower threshold.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function whereContains(Builder $query, string $column, string $term, ?string $locale = null, int $minLength = self::MIN_TERM_LENGTH): Builder
    {
        $pattern = self::likePattern($term, $minLength);

        if ($pattern === null) {
            return $query;
        }

        $expression = TranslationsColumn::searchExpression($query->qualifyColumn($column), self::locale($locale));

        return $query->whereRaw("{$expression} LIKE ?", [$pattern]);
    }

    /**
     * Sort by the text in the locale with a uk fallback, then by id.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function orderBy(Builder $query, string $column, string $direction = 'asc', ?string $locale = null): Builder
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        $expression = TranslationsColumn::sortExpression($query->qualifyColumn($column), self::locale($locale));

        return $query->orderByRaw("{$expression} {$direction}")
            ->orderBy($query->getModel()->getQualifiedKeyName(), $direction);
    }

    /**
     * A page of the query sorted as orderBy() does, for tables of many
     * records.
     *
     * The database expects matches to be spread evenly over the alphabet and
     * looks for them in the order of the sort index. Records with one popular
     * name stand together, so it may read most of the table before the first
     * of them. Few matches are therefore found first and sorted after; many
     * are read in order, as sorting them all would take longer.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query  filtered, not ordered
     * @return LengthAwarePaginator<int, TModel>
     */
    public static function paginate(Builder $query, string $column, string $direction, int $perPage, int $sortAfterUpTo = self::SORT_AFTER_UP_TO): LengthAwarePaginator
    {
        $total = $query->toBase()->getCountForPagination();

        if ($total <= $sortAfterUpTo) {
            $model = $query->getModel();

            // PostgreSQL does not merge a subquery with an offset into the outer query.
            $query = $model->newQueryWithoutScopes()
                ->setEagerLoads($query->getEagerLoads())
                ->fromSub($query->clone()->offset(0), $model->getTable());
        }

        return self::orderBy($query, $column, $direction)->paginate($perPage, total: $total);
    }

    /**
     * How many records of the base query match the term only in each other
     * locale; empty when the term is too short.
     *
     * The base query carries list filters but not the search filter itself;
     * its order, limit and offset are ignored.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $base
     * @return array<string, int>
     */
    public static function otherLocaleCounts(Builder $base, string $column, string $term, ?string $locale = null): array
    {
        if (self::likePattern($term) === null) {
            return [];
        }

        $row = (array) self::otherLocaleCountsQuery($base, $column, $term, $locale)->first();

        return array_map(intval(...), $row);
    }

    /**
     * The single query behind otherLocaleCounts(), exposed to inspect its plan.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $base
     */
    public static function otherLocaleCountsQuery(Builder $base, string $column, string $term, ?string $locale = null): QueryBuilder
    {
        $pattern = self::likePattern($term) ?? '';
        $current = self::locale($locale);
        $column = $base->qualifyColumn($column);
        $locales = self::locales();

        $matches = $base->clone()->toBase()->reorder()->limit(null)->offset(0)->select([]);
        $conditions = [];

        foreach ($locales as $locale) {
            $expression = TranslationsColumn::searchExpression($column, $locale);
            $matches->selectRaw("COALESCE({$expression} LIKE ?, false) AS matches_{$locale}", [$pattern]);
            $conditions[] = "{$expression} LIKE ?";
        }

        $matches->whereRaw('('.implode(' OR ', $conditions).')', array_fill(0, count($locales), $pattern));

        $counts = DB::query()->fromSub($matches, 'matches');

        foreach ($locales as $locale) {
            if ($locale !== $current) {
                $counts->selectRaw("count(*) FILTER (WHERE matches_{$locale} AND NOT matches_{$current}) AS {$locale}");
            }
        }

        return $counts;
    }

    /**
     * The LIKE pattern for a term in lower case, matching at any position,
     * or null when the term is too short.
     */
    public static function likePattern(string $term, int $minLength = self::MIN_TERM_LENGTH): ?string
    {
        $term = trim($term, Translations::WHITESPACE);

        if (mb_strlen($term) < $minLength) {
            return null;
        }

        return '%'.addcslashes(mb_strtolower($term), '%_\\').'%';
    }

    /**
     * The requested locale or the interface one, limited to content locales.
     */
    private static function locale(?string $locale): string
    {
        $locale ??= app()->getLocale();

        return in_array($locale, self::locales(), true) ? $locale : Translations::FALLBACK_LOCALE;
    }

    /**
     * @return list<string>
     */
    private static function locales(): array
    {
        return config('app.locales');
    }
}
