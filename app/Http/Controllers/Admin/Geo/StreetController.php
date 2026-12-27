<?php

namespace App\Http\Controllers\Admin\Geo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Geo\StreetRequest;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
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
 * The list, the page and the forms of streets of settlements.
 *
 * Permissions are checked by the admin.can middleware of each route.
 */
class StreetController extends Controller
{
    public const int PER_PAGE = 25;

    public function index(Request $request, PermissionChecker $can): Response|RedirectResponse
    {
        $list = ListQuery::fromRequest($request, ['name'], ['settlement' => null, 'type' => null]);
        $term = GeoText::normalize($list->search);
        $filtered = ParentFilter::apply(Street::query(), $list->filter('settlement'), 'settlement_id');
        $filtered = ParentFilter::apply($filtered, $list->filter('type'), 'street_type_id');
        $query = TranslationSearch::whereContains($filtered->clone(), 'name', $term)
            ->with(['streetType', 'settlement.country', 'settlement.region', 'settlement.district']);

        $items = TranslationSearch::paginate($query, 'name', $list->direction, self::PER_PAGE)->withQueryString();
        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        $abilities = GeoAbilities::for('streets');

        return Inertia::render('Admin/Geo/Streets/Index', [
            'title' => __('ui.geo.streets.title'),
            'abilities' => Abilities::resolve($can, [
                'create' => $abilities['create'],
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
                'trash' => $abilities['trash'],
            ]),
            'createUrl' => route('admin.geo.streets.create'),
            'trashUrl' => route('admin.geo.streets.trash.index'),
            'items' => $items->through(fn (Street $street): array => [
                'id' => $street->id,
                'name' => $street->name->get(),
                'type' => $street->streetType?->short_name->get(),
                'settlement' => $street->settlement->label(),
                'postal_code' => $street->postal_code,
                'showUrl' => route('admin.geo.streets.show', $street),
                'editUrl' => route('admin.geo.streets.edit', $street),
                'destroyUrl' => route('admin.geo.streets.destroy', $street->id),
            ]),
            'search' => $list->search,
            'otherLocaleCounts' => TranslationSearch::otherLocaleCounts($filtered, 'name', $term),
            'filterValues' => [
                'settlement' => ParentFilter::value('settlements', $list->filter('settlement')),
                'type' => ParentFilter::value('street-types', $list->filter('type')),
            ],
            'lookupUrls' => self::lookupUrls(),
        ]);
    }

    public function show(Street $street, PermissionChecker $can): Response
    {
        $abilities = GeoAbilities::for('streets');

        return Inertia::render('Admin/Geo/Streets/Show', [
            'title' => $street->label(),
            'street' => [
                'name' => $street->name->toArray(),
                'type' => $street->streetType?->name->get(),
                'settlement' => $street->settlement->label(),
                'postal_code' => $street->postal_code,
            ],
            'history' => ActivityPresenter::for($street, [
                'name' => 'ui.geo.streets.fields.name',
                'settlement_id' => 'ui.geo.streets.fields.settlement_id',
                'street_type_id' => 'ui.geo.streets.fields.street_type_id',
                'postal_code' => 'ui.geo.streets.fields.postal_code',
            ], [
                'settlement_id' => Settlement::class,
                'street_type_id' => StreetType::class,
            ]),
            'abilities' => Abilities::resolve($can, [
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
            ]),
            'editUrl' => route('admin.geo.streets.edit', $street),
            'destroyUrl' => route('admin.geo.streets.destroy', $street->id),
            'listUrl' => route('admin.geo.streets.index'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Geo/Streets/Create', [
            'title' => __('ui.geo.streets.create'),
            'action' => route('admin.geo.streets.store'),
            'listUrl' => route('admin.geo.streets.index'),
            'street' => ['name' => [], 'settlement_id' => null, 'street_type_id' => null, 'postal_code' => null],
            'choices' => ['settlement' => null, 'type' => null],
            'lookupUrls' => self::lookupUrls(),
        ]);
    }

    public function store(StreetRequest $request): RedirectResponse
    {
        $street = $request->saving(function () use ($request): Street {
            ActiveRecordLock::parents($request->parents());

            return Street::create($request->validated());
        });

        return $this->saved($street);
    }

    public function edit(Street $street): Response
    {
        return Inertia::render('Admin/Geo/Streets/Edit', [
            'title' => __('ui.form.editTitle', ['title' => $street->label()]),
            'action' => route('admin.geo.streets.update', $street),
            'listUrl' => route('admin.geo.streets.index'),
            'showUrl' => route('admin.geo.streets.show', $street),
            'street' => [
                'name' => $street->name->toArray(),
                'settlement_id' => $street->settlement_id,
                'street_type_id' => $street->street_type_id,
                'postal_code' => $street->postal_code,
            ],
            'choices' => [
                'settlement' => Lookup::show('settlements', $street->settlement_id),
                'type' => $street->street_type_id === null ? null : Lookup::show('street-types', $street->street_type_id),
            ],
            'lookupUrls' => self::lookupUrls(),
        ]);
    }

    public function update(StreetRequest $request, Street $street): RedirectResponse
    {
        $request->saving(function () use ($request, $street): void {
            ActiveRecordLock::record($street);
            ActiveRecordLock::parents($request->parents());
            $street->update($request->validated());
        });

        return $this->saved($street);
    }

    /**
     * @return array{settlement: string, type: string}
     */
    private static function lookupUrls(): array
    {
        return [
            'settlement' => ParentFilter::lookupUrl('settlements'),
            'type' => ParentFilter::lookupUrl('street-types'),
        ];
    }

    /**
     * Back to the list with a toast that names the street with its type.
     */
    private function saved(Street $street): RedirectResponse
    {
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $street->unsetRelation('streetType')->label()]));

        return redirect()->route('admin.geo.streets.index');
    }
}
