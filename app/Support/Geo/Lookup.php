<?php

namespace App\Support\Geo;

use App\Models\Contracts\Labelled;
use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use App\Rules\PostalCode;
use App\Support\Translations\Translations;
use App\Support\Translations\TranslationsColumn;
use App\Support\Translations\TranslationSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use InvalidArgumentException;

/**
 * Suggestions from the geography reference books for the choice fields of
 * forms, as the user types.
 *
 * Only active records are suggested, a page at a time, labelled in the
 * interface language. Names that start with the term come first, then the
 * rest, each group by name. Access is not checked here: anyone who reaches
 * the admin may get suggestions.
 */
final class Lookup
{
    /**
     * Reference books, as they appear in addresses.
     */
    public const KINDS = ['countries', 'regions', 'districts', 'settlements', 'streets', 'street-types'];

    public const PAGE_SIZE = 20;

    /**
     * Shorter terms suggest nothing, except for the books listed in
     * BROWSABLE, which offer their first records without a term.
     */
    public const MIN_TERM_LENGTH = 2;

    private const BROWSABLE = ['countries', 'street-types'];

    /**
     * Parents each book may be narrowed by, with the column of the record
     * that holds the parent or, for districts, the relation to reach it.
     */
    private const CONSTRAINTS = [
        'regions' => ['country' => 'country_id'],
        'districts' => ['country' => 'region.country_id', 'region' => 'region_id'],
        'settlements' => ['country' => 'country_id', 'region' => 'region_id', 'district' => 'district_id'],
        'streets' => ['settlement' => 'settlement_id'],
    ];

    /**
     * Parents the label reads, loaded with the trashed ones in one query each.
     */
    private const LABEL_PARENTS = [
        'districts' => ['region'],
        'settlements' => ['country', 'region', 'district'],
        'streets' => ['streetType'],
    ];

    /**
     * A page of suggestions for the term.
     *
     * @param  array<string, int>  $constraints  ids of parents by name: country, region, district, settlement
     * @return array{items: list<array{id: int, label: string}>, hasMore: bool}
     */
    public static function search(string $kind, string $term, array $constraints = [], int $page = 1): array
    {
        return match ($kind) {
            'countries' => self::searchIn(Country::query(), $kind, $term, $constraints, $page),
            'regions' => self::searchIn(Region::query(), $kind, $term, $constraints, $page),
            'districts' => self::searchIn(District::query(), $kind, $term, $constraints, $page),
            'settlements' => self::searchIn(Settlement::query(), $kind, $term, $constraints, $page),
            'streets' => self::searchIn(Street::query(), $kind, $term, $constraints, $page),
            'street-types' => self::searchIn(StreetType::query(), $kind, $term, $constraints, $page),
            default => throw self::unknown($kind),
        };
    }

    /**
     * The label of a chosen value, even when the record is in the trash, or
     * null when there is no such record.
     *
     * @return array{id: int, label: string, trashed: bool}|null
     */
    public static function show(string $kind, int $id): ?array
    {
        $record = match ($kind) {
            'countries' => Country::withTrashed()->find($id),
            'regions' => Region::withTrashed()->find($id),
            'districts' => District::withTrashed()->find($id),
            'settlements' => Settlement::withTrashed()->find($id),
            'streets' => Street::withTrashed()->find($id),
            'street-types' => StreetType::withTrashed()->find($id),
            default => throw self::unknown($kind),
        };

        if ($record === null) {
            return null;
        }

        return ['id' => $record->id, 'label' => $record->label(), 'trashed' => $record->trashed()];
    }

    /**
     * Active settlements with exactly this postal code, optionally in the
     * country, each once, by name. A code of no known format finds nothing.
     *
     * @return array{items: list<array{id: int, label: string}>, hasMore: bool}
     */
    public static function postalCodes(string $code, ?int $countryId = null, int $page = 1): array
    {
        $code = PostalCode::normalize($code);
        $country = $countryId === null ? null : Country::query()->find($countryId);

        if (($countryId !== null && $country === null) || ! PostalCode::matches($code, $country?->code)) {
            return self::nothing();
        }

        $query = Settlement::query()
            ->whereHas('postalCodes', fn (Builder $postalCodes) => $postalCodes->where('code', $code))
            ->when($country !== null, fn (Builder $settlements) => $settlements->where('country_id', $countryId));

        return self::page('settlements', TranslationSearch::orderBy($query, 'name'), $page);
    }

    /**
     * The primary postal code of an active settlement, null when it has no
     * codes, or false when there is no such active settlement.
     */
    public static function primaryPostalCode(int $settlementId): string|false|null
    {
        $settlement = Settlement::query()->find($settlementId);

        if ($settlement === null) {
            return false;
        }

        return $settlement->postalCodes()->where('is_primary', true)->value('code');
    }

    /**
     * An empty page.
     *
     * @return array{items: list<array{id: int, label: string}>, hasMore: bool}
     */
    public static function nothing(): array
    {
        return ['items' => [], 'hasMore' => false];
    }

    /**
     * Labelled records of the query, a page at a time.
     *
     * @template TModel of Model&Labelled
     *
     * @param  Builder<TModel>  $query  ordered active records
     * @return array{items: list<array{id: int, label: string}>, hasMore: bool}
     */
    public static function page(string $kind, Builder $query, int $page): array
    {
        $records = $query
            ->with(self::labelParents($kind))
            ->simplePaginate(self::PAGE_SIZE, page: max(1, $page));

        $items = [];

        foreach ($records->items() as $record) {
            $items[] = ['id' => (int) $record->getKey(), 'label' => $record->label()];
        }

        return ['items' => $items, 'hasMore' => $records->hasMorePages()];
    }

    /**
     * @template TModel of Model&Labelled
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, int>  $constraints
     * @return array{items: list<array{id: int, label: string}>, hasMore: bool}
     */
    private static function searchIn(Builder $query, string $kind, string $term, array $constraints, int $page): array
    {
        $term = GeoText::normalize(trim($term, Translations::WHITESPACE));

        if (! self::constrain($query, $kind, $constraints)) {
            return self::nothing();
        }

        if ($term === '' && in_array($kind, self::BROWSABLE, true)) {
            TranslationSearch::orderBy($query, 'name');

            return self::page($kind, $query, $page);
        }

        if (mb_strlen($term) < self::MIN_TERM_LENGTH) {
            return self::nothing();
        }

        self::match($query, $kind, $term);

        return self::page($kind, $query, $page);
    }

    /**
     * Narrow the query by the parents that were given. False when the
     * result is empty anyway: a parent is missing or in the trash, or a
     * street is looked up without its settlement.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, int>  $constraints
     */
    private static function constrain(Builder $query, string $kind, array $constraints): bool
    {
        $allowed = self::CONSTRAINTS[$kind] ?? [];

        if ($kind === 'streets' && ! isset($constraints['settlement'])) {
            return false;
        }

        foreach ($constraints as $parent => $id) {
            if (! isset($allowed[$parent])) {
                continue;
            }

            if (! self::parentIsActive($parent, $id)) {
                return false;
            }

            $column = $allowed[$parent];

            if (str_contains($column, '.')) {
                [$relation, $column] = explode('.', $column, 2);
                $query->whereHas($relation, fn (Builder $parentQuery) => $parentQuery->where($column, $id));
            } else {
                $query->where($query->qualifyColumn($column), $id);
            }
        }

        return true;
    }

    private static function parentIsActive(string $parent, int $id): bool
    {
        return match ($parent) {
            'country' => Country::query()->whereKey($id)->exists(),
            'region' => Region::query()->whereKey($id)->exists(),
            'district' => District::query()->whereKey($id)->exists(),
            'settlement' => Settlement::query()->whereKey($id)->exists(),
            default => false,
        };
    }

    /**
     * Keep records whose name contains the term, with the alternative names
     * of settlements and the exact codes of countries, and order them.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    private static function match(Builder $query, string $kind, string $term): void
    {
        $locale = app()->getLocale();
        $locale = in_array($locale, config('app.locales'), true) ? $locale : Translations::FALLBACK_LOCALE;
        $name = TranslationsColumn::searchExpression($query->qualifyColumn('name'), $locale);
        $contains = TranslationSearch::likePattern($term, self::MIN_TERM_LENGTH);
        $startsWith = addcslashes(mb_strtolower($term), '%_\\').'%';

        $query->where(function (Builder $query) use ($kind, $name, $contains, $term): void {
            $query->whereRaw("{$name} LIKE ?", [$contains]);

            if ($kind === 'settlements') {
                $query->orWhereHas('aliases', fn (Builder $aliases) => $aliases->whereRaw('lower(name) LIKE ?', [$contains]));
            }

            if ($kind === 'countries') {
                $query->orWhere($query->qualifyColumn('code'), mb_strtoupper($term));
            }
        });

        $query->orderByRaw("COALESCE({$name} LIKE ?, false) DESC", [$startsWith]);
        TranslationSearch::orderBy($query, 'name');
    }

    /**
     * @return array<string, \Closure(Relation<*, *, *>): mixed>
     */
    private static function labelParents(string $kind): array
    {
        $parents = [];

        foreach (self::LABEL_PARENTS[$kind] ?? [] as $relation) {
            $parents[$relation] = fn (Relation $parent) => $parent->withoutGlobalScope(SoftDeletingScope::class);
        }

        return $parents;
    }

    private static function unknown(string $kind): InvalidArgumentException
    {
        return new InvalidArgumentException("Unknown geography reference book: {$kind}");
    }
}
