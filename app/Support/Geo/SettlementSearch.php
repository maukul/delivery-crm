<?php

namespace App\Support\Geo;

use App\Models\Geo\Settlement;
use App\Support\Translations\TranslationSearch;
use Illuminate\Database\Eloquent\Builder;

/**
 * Search of the list of settlements: the name in the interface language or
 * any alternative name contains the term (FR-003-35). Apostrophes of the
 * term are unified as in the saved names.
 */
final class SettlementSearch
{
    /**
     * @param  Builder<Settlement>  $query
     * @return Builder<Settlement>
     */
    public static function apply(Builder $query, string $term): Builder
    {
        $term = GeoText::normalize($term);
        $pattern = TranslationSearch::likePattern($term);

        if ($pattern === null) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term, $pattern): void {
            TranslationSearch::whereContains($query, 'name', $term);
            $query->orWhereHas('aliases', fn (Builder $aliases) => $aliases->whereRaw('lower(name) LIKE ?', [$pattern]));
        });
    }

    /**
     * Settlements that the term does not find by an alternative name: the
     * base of the counts of other languages, so that a match by an
     * alternative name, already on the list, is not offered again.
     *
     * @param  Builder<Settlement>  $query
     * @return Builder<Settlement>
     */
    public static function withoutAliasMatches(Builder $query, string $term): Builder
    {
        $pattern = TranslationSearch::likePattern(GeoText::normalize($term));

        if ($pattern === null) {
            return $query;
        }

        return $query->whereDoesntHave('aliases', fn (Builder $aliases) => $aliases->whereRaw('lower(name) LIKE ?', [$pattern]));
    }
}
