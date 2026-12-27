<?php

namespace App\Http\Controllers\Admin\Geo;

use App\Actions\Geo\TransferChildren;
use App\Actions\Geo\UpdateWithChildren;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Geo\RegionRequest;
use App\Models\Geo\Country;
use App\Models\Geo\Region;
use App\Support\Admin\Abilities;
use App\Support\Admin\ActivityPresenter;
use App\Support\Admin\ListQuery;
use App\Support\Admin\PageNumber;
use App\Support\Admin\PermissionChecker;
use App\Support\Admin\Toast;
use App\Support\Database\ActiveRecordLock;
use App\Support\Geo\GeoAbilities;
use App\Support\Geo\GeoText;
use App\Support\Geo\Lookup;
use App\Support\Geo\ParentFilter;
use App\Support\Translations\TranslationSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The list, the page and the forms of regions.
 *
 * Permissions are checked by the admin.can middleware of each route.
 */
class RegionController extends Controller
{
    public const int PER_PAGE = 25;

    public function index(Request $request, PermissionChecker $can): Response|RedirectResponse
    {
        $list = ListQuery::fromRequest($request, ['name'], ['country' => null]);
        $term = GeoText::normalize($list->search);
        $filtered = ParentFilter::apply(Region::query(), $list->filter('country'), 'country_id');
        $query = TranslationSearch::whereContains($filtered->clone(), 'name', $term)->with('country');
        TranslationSearch::orderBy($query, 'name', $list->direction);

        $items = $query->paginate(self::PER_PAGE)->withQueryString();
        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        $abilities = GeoAbilities::for('regions');

        return Inertia::render('Admin/Geo/Regions/Index', [
            'title' => __('ui.geo.regions.title'),
            'abilities' => Abilities::resolve($can, [
                'create' => $abilities['create'],
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
                'trash' => $abilities['trash'],
            ]),
            'createUrl' => route('admin.geo.regions.create'),
            'trashUrl' => route('admin.geo.regions.trash.index'),
            'items' => $items->through(fn (Region $region): array => [
                'id' => $region->id,
                'name' => $region->name->get(),
                'country' => $region->country->name->get(),
                'showUrl' => route('admin.geo.regions.show', $region),
                'editUrl' => route('admin.geo.regions.edit', $region),
                'destroyUrl' => route('admin.geo.regions.destroy', $region->id),
            ]),
            'search' => $list->search,
            'otherLocaleCounts' => TranslationSearch::otherLocaleCounts($filtered, 'name', $term),
            'filterValues' => ['country' => ParentFilter::value('countries', $list->filter('country'))],
            'lookupUrls' => ['country' => ParentFilter::lookupUrl('countries')],
        ]);
    }

    public function show(Region $region, PermissionChecker $can): Response
    {
        $abilities = GeoAbilities::for('regions');

        return Inertia::render('Admin/Geo/Regions/Show', [
            'title' => $region->label(),
            'region' => [
                'name' => $region->name->toArray(),
                'country' => $region->country->name->get(),
            ],
            'history' => ActivityPresenter::for($region, [
                'name' => 'ui.geo.regions.fields.name',
                'country_id' => 'ui.geo.regions.fields.country_id',
            ], ['country_id' => Country::class]),
            'abilities' => Abilities::resolve($can, [
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
            ]),
            'editUrl' => route('admin.geo.regions.edit', $region),
            'destroyUrl' => route('admin.geo.regions.destroy', $region->id),
            'listUrl' => route('admin.geo.regions.index'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Geo/Regions/Create', [
            'title' => __('ui.geo.regions.create'),
            'action' => route('admin.geo.regions.store'),
            'listUrl' => route('admin.geo.regions.index'),
            'region' => ['name' => [], 'country_id' => null],
            'choices' => ['country' => null],
            'lookupUrls' => ['country' => ParentFilter::lookupUrl('countries')],
        ]);
    }

    public function store(RegionRequest $request): RedirectResponse
    {
        $region = $request->saving(function () use ($request): Region {
            ActiveRecordLock::parents([
                'country_id' => [Country::class, $request->validated('country_id')],
            ]);

            return Region::create($request->validated());
        });

        return $this->saved($region);
    }

    public function edit(Region $region): Response
    {
        return Inertia::render('Admin/Geo/Regions/Edit', [
            'title' => __('ui.form.editTitle', ['title' => $region->name->get()]),
            'action' => route('admin.geo.regions.update', $region),
            'listUrl' => route('admin.geo.regions.index'),
            'showUrl' => route('admin.geo.regions.show', $region),
            'region' => [
                'name' => $region->name->toArray(),
                'country_id' => $region->country_id,
            ],
            'choices' => ['country' => Lookup::show('countries', $region->country_id)],
            'lookupUrls' => ['country' => ParentFilter::lookupUrl('countries')],
        ]);
    }

    public function update(RegionRequest $request, Region $region, UpdateWithChildren $save): RedirectResponse
    {
        $confirmed = $request->validated('transfer_confirmed');
        $moved = $request->saving(fn (): array => $save->handle($region, $request->safe()->except('transfer_confirmed'), $confirmed === null ? null : (int) $confirmed), attempts: 3);

        $response = $this->saved($region);

        if ($moved !== []) {
            Toast::push(Toast::INFO, __('geo.transfer.done', ['items' => TransferChildren::describe($moved)]));
        }

        return $response;
    }

    /**
     * Back to the list with a toast that names the record.
     */
    private function saved(Region $region): RedirectResponse
    {
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $region->name->get()]));

        return redirect()->route('admin.geo.regions.index');
    }
}
