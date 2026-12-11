<?php

namespace App\Support\Admin;

use App\Support\Translations\Translations;
use Illuminate\Http\Request;

/**
 * The search, sort and filters of a list page as its address carries them.
 *
 * Values the list does not know are ignored rather than rejected, so an old
 * or edited address still opens the list: an unknown sort column means the
 * default order, an unknown filter value means no filter.
 */
final readonly class ListQuery
{
    /**
     * @param  'asc'|'desc'  $direction
     * @param  array<string, ?string>  $filter  every known filter, null when not set
     */
    private function __construct(
        public string $search,
        public ?string $sort,
        public string $direction,
        public array $filter,
    ) {}

    /**
     * @param  list<string>  $sortable  columns the list may be sorted by
     * @param  array<string, ?list<string>>  $filters  filter => allowed values, or null for any non-empty text
     */
    public static function fromRequest(Request $request, array $sortable, array $filters): self
    {
        $search = $request->query('search');
        $sort = $request->query('sort');
        $sort = is_string($sort) && in_array($sort, $sortable, true) ? $sort : null;
        $direction = $sort !== null && $request->query('direction') === 'desc' ? 'desc' : 'asc';

        return new self(
            is_string($search) ? $search : '',
            $sort,
            $direction,
            self::filters($request->query('filter'), $filters),
        );
    }

    /**
     * The value of a filter, or null when it is not set.
     */
    public function filter(string $key): ?string
    {
        return $this->filter[$key] ?? null;
    }

    /**
     * How many filters are set; the search does not count.
     */
    public function activeFilterCount(): int
    {
        return count(array_filter($this->filter, fn (?string $value): bool => $value !== null));
    }

    /**
     * @param  array<string, ?list<string>>  $known
     * @return array<string, ?string>
     */
    private static function filters(mixed $input, array $known): array
    {
        $input = is_array($input) ? $input : [];
        $filter = [];

        foreach ($known as $key => $allowed) {
            $value = $input[$key] ?? null;
            $value = is_string($value) ? trim($value, Translations::WHITESPACE) : '';

            $filter[$key] = $value === '' || ($allowed !== null && ! in_array($value, $allowed, true)) ? null : $value;
        }

        return $filter;
    }
}
