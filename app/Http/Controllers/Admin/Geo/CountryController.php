<?php

namespace App\Http\Controllers\Admin\Geo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Geo\CountryRequest;
use App\Models\Geo\Country;
use App\Support\Admin\Abilities;
use App\Support\Admin\ActivityPresenter;
use App\Support\Admin\CodeSearch;
use App\Support\Admin\ListQuery;
use App\Support\Admin\PageNumber;
use App\Support\Admin\PermissionChecker;
use App\Support\Admin\Toast;
use App\Support\Database\ActiveRecordLock;
use App\Support\Geo\GeoAbilities;
use App\Support\Geo\GeoText;
use App\Support\Translations\TranslationSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The list, the page and the forms of countries.
 *
 * Permissions are checked by the admin.can middleware of each route.
 */
class CountryController extends Controller
{
    public const int PER_PAGE = 25;

    /**
     * Columns the list may be sorted by.
     *
     * @var list<string>
     */
    private const array SORTABLE = ['name', 'code'];

    public function index(Request $request, PermissionChecker $can): Response|RedirectResponse
    {
        $list = ListQuery::fromRequest($request, self::SORTABLE, []);
        $term = GeoText::normalize($list->search);
        $query = CodeSearch::apply(Country::query(), $term);

        match ($list->sort) {
            'code' => $query->orderByRaw('code COLLATE "C" '.$list->direction)->orderBy('id', $list->direction),
            default => TranslationSearch::orderBy($query, 'name', $list->direction),
        };

        $items = $query->paginate(self::PER_PAGE)->withQueryString();
        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        $abilities = GeoAbilities::for('countries');

        return Inertia::render('Admin/Geo/Countries/Index', [
            'title' => __('ui.geo.countries.title'),
            'abilities' => Abilities::resolve($can, [
                'create' => $abilities['create'],
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
                'trash' => $abilities['trash'],
            ]),
            'createUrl' => route('admin.geo.countries.create'),
            'trashUrl' => route('admin.geo.countries.trash.index'),
            'items' => $items->through(fn (Country $country): array => [
                'id' => $country->id,
                'name' => $country->name->get(),
                'code' => $country->code,
                'showUrl' => route('admin.geo.countries.show', $country),
                'editUrl' => route('admin.geo.countries.edit', $country),
                'destroyUrl' => route('admin.geo.countries.destroy', $country->id),
            ]),
            'search' => $list->search,
            'otherLocaleCounts' => TranslationSearch::otherLocaleCounts(Country::query(), 'name', $term),
        ]);
    }

    public function show(Country $country, PermissionChecker $can): Response
    {
        $abilities = GeoAbilities::for('countries');

        return Inertia::render('Admin/Geo/Countries/Show', [
            'title' => $country->label(),
            'country' => self::fields($country),
            'history' => ActivityPresenter::for($country, [
                'name' => 'ui.geo.countries.fields.name',
                'code' => 'ui.geo.countries.fields.code',
            ]),
            'abilities' => Abilities::resolve($can, [
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
            ]),
            'editUrl' => route('admin.geo.countries.edit', $country),
            'destroyUrl' => route('admin.geo.countries.destroy', $country->id),
            'listUrl' => route('admin.geo.countries.index'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Geo/Countries/Create', [
            'title' => __('ui.geo.countries.create'),
            'action' => route('admin.geo.countries.store'),
            'listUrl' => route('admin.geo.countries.index'),
            'country' => ['name' => [], 'code' => ''],
        ]);
    }

    public function store(CountryRequest $request): RedirectResponse
    {
        $country = $request->saving(fn (): Country => Country::create($request->validated()));

        return $this->saved($country);
    }

    public function edit(Country $country): Response
    {
        return Inertia::render('Admin/Geo/Countries/Edit', [
            'title' => __('ui.form.editTitle', ['title' => $country->name->get()]),
            'action' => route('admin.geo.countries.update', $country),
            'listUrl' => route('admin.geo.countries.index'),
            'showUrl' => route('admin.geo.countries.show', $country),
            'country' => self::fields($country),
        ]);
    }

    public function update(CountryRequest $request, Country $country): RedirectResponse
    {
        $request->saving(function () use ($request, $country): void {
            ActiveRecordLock::record($country);
            $country->update($request->validated());
        });

        return $this->saved($country);
    }

    /**
     * Back to the list with a toast that names the record.
     */
    private function saved(Country $country): RedirectResponse
    {
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $country->name->get()]));

        return redirect()->route('admin.geo.countries.index');
    }

    /**
     * The fields of the form and of the page, with every translation of the name.
     *
     * @return array{name: array<string, string>, code: string}
     */
    private static function fields(Country $country): array
    {
        return [
            'name' => $country->name->toArray(),
            'code' => $country->code,
        ];
    }
}
