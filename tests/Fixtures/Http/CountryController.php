<?php

namespace Tests\Fixtures\Http;

use App\Http\Controllers\Controller;
use App\Support\Admin\Abilities;
use App\Support\Admin\PageNumber;
use App\Support\Admin\PermissionChecker;
use App\Support\Translations\TranslationSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Tests\Fixtures\Models\Country;

/**
 * The list of fixture countries, built the way a domain list page is: search
 * by the translated name, filters, sorting, pages and the actions the staff
 * member may take.
 */
class CountryController extends Controller
{
    public const int PER_PAGE = 10;

    /**
     * Columns the list may be sorted by.
     *
     * @var list<string>
     */
    private const array SORTABLE = ['name', 'area'];

    public function index(Request $request, PermissionChecker $can): Response|RedirectResponse
    {
        $search = is_string($request->query('search')) ? $request->query('search') : '';
        $filter = $this->filter($request);
        [$sort, $direction] = $this->sort($request);

        $filtered = $this->applyFilter(Country::query(), $filter);
        $query = TranslationSearch::whereContains($filtered->clone(), 'name', $search);

        if ($sort === 'name') {
            TranslationSearch::orderBy($query, 'name', $direction);
        } elseif ($sort === 'area') {
            $query->orderByRaw('area '.$direction.' nulls last')->orderBy('id', $direction);
        } else {
            $query->orderBy('id');
        }

        $items = $query->paginate(self::PER_PAGE)->withQueryString();
        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        return Inertia::render('Countries/Index', [
            'title' => __('fixtures.menu.countries'),
            'abilities' => Abilities::resolve($can, [
                'create' => 'countries.create',
                'update' => 'countries.update',
                'delete' => 'countries.delete',
                'trash' => 'countries.trash',
            ]),
            'createUrl' => route('admin.countries.create'),
            'trashUrl' => route('admin.countries.trash.index'),
            'items' => $items->through(fn (Country $country): array => [
                'id' => $country->id,
                'name' => $country->name->get(),
                'code' => $country->code,
                'area' => $country->area === null ? null : (float) $country->area,
                'editUrl' => route('admin.countries.edit', $country),
                'destroyUrl' => route('admin.countries.destroy', $country->id),
            ]),
            'search' => $search,
            'otherLocaleCounts' => TranslationSearch::otherLocaleCounts($filtered, 'name', $search),
            'texts' => __('fixtures.countries'),
        ]);
    }

    /**
     * The filters in the address; values the list does not know are ignored.
     *
     * @return array{code: ?string, has_area: ?string}
     */
    private function filter(Request $request): array
    {
        $filter = $request->query('filter');
        $filter = is_array($filter) ? $filter : [];
        $code = is_string($filter['code'] ?? null) ? trim($filter['code']) : '';
        $hasArea = $filter['has_area'] ?? null;

        return [
            'code' => $code === '' ? null : $code,
            'has_area' => in_array($hasArea, ['1', '0'], true) ? $hasArea : null,
        ];
    }

    /**
     * @param  Builder<Country>  $query
     * @param  array{code: ?string, has_area: ?string}  $filter
     * @return Builder<Country>
     */
    private function applyFilter(Builder $query, array $filter): Builder
    {
        return $query
            ->when($filter['code'] !== null, fn (Builder $query) => $query->whereRaw('upper(code) = ?', [mb_strtoupper((string) $filter['code'])]))
            ->when($filter['has_area'] === '1', fn (Builder $query) => $query->whereNotNull('area'))
            ->when($filter['has_area'] === '0', fn (Builder $query) => $query->whereNull('area'));
    }

    /**
     * The sorted column and direction; an unknown column means the default order.
     *
     * @return array{0: ?string, 1: 'asc'|'desc'}
     */
    private function sort(Request $request): array
    {
        $sort = $request->query('sort');
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        return [in_array($sort, self::SORTABLE, true) ? $sort : null, $direction];
    }
}
