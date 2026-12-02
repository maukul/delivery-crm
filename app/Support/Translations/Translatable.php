<?php

namespace App\Support\Translations;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Search and sort scopes for models with translations columns.
 */
trait Translatable
{
    /**
     * Keep records whose text in the interface locale contains the term.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function whereTranslationContains(Builder $query, string $column, string $term, ?string $locale = null): void
    {
        TranslationSearch::whereContains($query, $column, $term, $locale);
    }

    /**
     * Sort by the text in the interface locale with a uk fallback.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function orderByTranslation(Builder $query, string $column, string $direction = 'asc', ?string $locale = null): void
    {
        TranslationSearch::orderBy($query, $column, $direction, $locale);
    }
}
