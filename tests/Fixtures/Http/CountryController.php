<?php

namespace Tests\Fixtures\Http;

use App\Http\Controllers\Controller;
use App\Support\Admin\Abilities;
use App\Support\Admin\ListQuery;
use App\Support\Admin\PageNumber;
use App\Support\Admin\PermissionChecker;
use App\Support\Admin\Toast;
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
    public const int PER_PAGE = 25;

    /**
     * Columns the list may be sorted by.
     *
     * @var list<string>
     */
    private const array SORTABLE = ['name', 'area'];

    public function index(Request $request, PermissionChecker $can): Response|RedirectResponse
    {
        $list = ListQuery::fromRequest($request, self::SORTABLE, ['code' => null, 'has_area' => ['1', '0']]);
        $search = $list->search;
        $filtered = $this->applyFilter(Country::query(), $list->filter);
        $query = TranslationSearch::whereContains($filtered->clone(), 'name', $search);

        if ($list->sort === 'name') {
            TranslationSearch::orderBy($query, 'name', $list->direction);
        } elseif ($list->sort === 'area') {
            $query->orderByRaw('area '.$list->direction.' nulls last')->orderBy('id', $list->direction);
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

    public function create(): Response
    {
        return Inertia::render('Countries/Create', [
            'title' => __('fixtures.countries.create'),
            'action' => route('admin.countries.store'),
            'listUrl' => route('admin.countries.index'),
            'texts' => __('fixtures.countries'),
        ]);
    }

    public function store(CountryRequest $request): RedirectResponse
    {
        $country = Country::create($request->validated());

        return $this->saved($country);
    }

    public function edit(Country $country): Response
    {
        $title = __('ui.form.editTitle', ['title' => $country->name->get()]);

        return Inertia::render('Countries/Edit', [
            'title' => $title,
            'action' => route('admin.countries.update', $country),
            'listUrl' => route('admin.countries.index'),
            'country' => [
                'name' => $country->name->toArray(),
                'code' => $country->code,
                'area' => $country->area === null ? null : (float) $country->area,
            ],
            'texts' => __('fixtures.countries'),
        ]);
    }

    public function update(CountryRequest $request, Country $country): RedirectResponse
    {
        $country->update($request->validated());

        return $this->saved($country);
    }

    /**
     * Back to the list with a toast that names the record.
     */
    private function saved(Country $country): RedirectResponse
    {
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $country->name->get()]));

        return redirect()->route('admin.countries.index');
    }

    /**
     * @param  Builder<Country>  $query
     * @param  array<string, ?string>  $filter
     * @return Builder<Country>
     */
    private function applyFilter(Builder $query, array $filter): Builder
    {
        return $query
            ->when($filter['code'] !== null, fn (Builder $query) => $query->whereRaw('upper(code) = ?', [mb_strtoupper((string) $filter['code'])]))
            ->when($filter['has_area'] === '1', fn (Builder $query) => $query->whereNotNull('area'))
            ->when($filter['has_area'] === '0', fn (Builder $query) => $query->whereNull('area'));
    }
}
