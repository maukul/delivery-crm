<?php

namespace App\Http\Controllers\Admin\Geo;

use App\Actions\Geo\TransferChildren;
use App\Actions\Geo\UpdateWithChildren;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Geo\DistrictRequest;
use App\Models\Geo\District;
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
 * The list, the page and the forms of districts. The country of a district
 * is the one of its region: shown, never entered.
 *
 * Permissions are checked by the admin.can middleware of each route.
 */
class DistrictController extends Controller
{
    public const int PER_PAGE = 25;

    public function index(Request $request, PermissionChecker $can): Response|RedirectResponse
    {
        $list = ListQuery::fromRequest($request, ['name'], ['country' => null, 'region' => null]);
        $term = GeoText::normalize($list->search);
        $filtered = ParentFilter::apply(District::query(), $list->filter('country'), 'region.country_id');
        $filtered = ParentFilter::apply($filtered, $list->filter('region'), 'region_id');
        $query = TranslationSearch::whereContains($filtered->clone(), 'name', $term)->with('region.country');
        TranslationSearch::orderBy($query, 'name', $list->direction);

        $items = $query->paginate(self::PER_PAGE)->withQueryString();
        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        $abilities = GeoAbilities::for('districts');

        return Inertia::render('Admin/Geo/Districts/Index', [
            'title' => __('ui.geo.districts.title'),
            'abilities' => Abilities::resolve($can, [
                'create' => $abilities['create'],
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
                'trash' => $abilities['trash'],
            ]),
            'createUrl' => route('admin.geo.districts.create'),
            'trashUrl' => route('admin.geo.districts.trash.index'),
            'items' => $items->through(fn (District $district): array => [
                'id' => $district->id,
                'name' => $district->name->get(),
                'region' => $district->region->name->get(),
                'country' => $district->region->country->name->get(),
                'showUrl' => route('admin.geo.districts.show', $district),
                'editUrl' => route('admin.geo.districts.edit', $district),
                'destroyUrl' => route('admin.geo.districts.destroy', $district->id),
            ]),
            'search' => $list->search,
            'otherLocaleCounts' => TranslationSearch::otherLocaleCounts($filtered, 'name', $term),
            'filterValues' => [
                'country' => ParentFilter::value('countries', $list->filter('country')),
                'region' => ParentFilter::value('regions', $list->filter('region')),
            ],
            'lookupUrls' => [
                'country' => ParentFilter::lookupUrl('countries'),
                'region' => ParentFilter::lookupUrl('regions'),
            ],
        ]);
    }

    public function show(District $district, PermissionChecker $can): Response
    {
        $abilities = GeoAbilities::for('districts');

        return Inertia::render('Admin/Geo/Districts/Show', [
            'title' => $district->label(),
            'district' => [
                'name' => $district->name->toArray(),
                'region' => $district->region->name->get(),
                'country' => $district->region->country->name->get(),
            ],
            'history' => ActivityPresenter::for($district, [
                'name' => 'ui.geo.districts.fields.name',
                'region_id' => 'ui.geo.districts.fields.region_id',
            ], ['region_id' => Region::class]),
            'abilities' => Abilities::resolve($can, [
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
            ]),
            'editUrl' => route('admin.geo.districts.edit', $district),
            'destroyUrl' => route('admin.geo.districts.destroy', $district->id),
            'listUrl' => route('admin.geo.districts.index'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Geo/Districts/Create', [
            'title' => __('ui.geo.districts.create'),
            'action' => route('admin.geo.districts.store'),
            'listUrl' => route('admin.geo.districts.index'),
            'district' => ['name' => [], 'region_id' => null],
            'choices' => ['region' => null],
            'lookupUrls' => ['region' => ParentFilter::lookupUrl('regions')],
        ]);
    }

    public function store(DistrictRequest $request): RedirectResponse
    {
        $district = $request->saving(function () use ($request): District {
            ActiveRecordLock::parents([
                'region_id' => [Region::class, $request->validated('region_id')],
            ]);

            return District::create($request->validated());
        });

        return $this->saved($district);
    }

    public function edit(District $district): Response
    {
        return Inertia::render('Admin/Geo/Districts/Edit', [
            'title' => __('ui.form.editTitle', ['title' => $district->name->get()]),
            'action' => route('admin.geo.districts.update', $district),
            'listUrl' => route('admin.geo.districts.index'),
            'showUrl' => route('admin.geo.districts.show', $district),
            'district' => [
                'name' => $district->name->toArray(),
                'region_id' => $district->region_id,
            ],
            'choices' => ['region' => Lookup::show('regions', $district->region_id)],
            'lookupUrls' => ['region' => ParentFilter::lookupUrl('regions')],
        ]);
    }

    public function update(DistrictRequest $request, District $district, UpdateWithChildren $save): RedirectResponse
    {
        $confirmed = $request->validated('transfer_confirmed');
        $moved = $request->saving(fn (): array => $save->handle($district, $request->safe()->except('transfer_confirmed'), $confirmed === null ? null : (int) $confirmed), attempts: 3);

        $response = $this->saved($district);

        if ($moved !== []) {
            Toast::push(Toast::INFO, __('geo.transfer.done', ['items' => TransferChildren::describe($moved)]));
        }

        return $response;
    }

    /**
     * Back to the list with a toast that names the record.
     */
    private function saved(District $district): RedirectResponse
    {
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $district->name->get()]));

        return redirect()->route('admin.geo.districts.index');
    }
}
