<?php

namespace App\Support\Admin;

use App\Support\Database\Identifier;
use App\Support\Translations\Translations;
use App\Support\Translations\TranslationSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Search of a list whose records have a translated name and a short code.
 *
 * From three characters the term matches the name in the interface language
 * or the code, at any position. Codes are often two characters long, so a
 * term of exactly two characters finds the record with that very code and
 * does not search names. A shorter term does not filter.
 */
final class CodeSearch
{
    /**
     * A term of this length matches whole codes only.
     */
    public const EXACT_CODE_LENGTH = 2;

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, string $term, string $nameColumn = 'name', string $codeColumn = 'code'): Builder
    {
        Identifier::assertValid($codeColumn);

        $term = trim($term, Translations::WHITESPACE);
        $code = $query->qualifyColumn($codeColumn);
        $pattern = TranslationSearch::likePattern($term);

        if ($pattern !== null) {
            return $query->where(function (Builder $query) use ($nameColumn, $term, $code, $pattern): void {
                TranslationSearch::whereContains($query, $nameColumn, $term);
                $query->orWhereRaw("lower({$code}) LIKE ?", [$pattern]);
            });
        }

        if (mb_strlen($term) === self::EXACT_CODE_LENGTH) {
            return $query->whereRaw("upper({$code}) = ?", [mb_strtoupper($term)]);
        }

        return $query;
    }
}
