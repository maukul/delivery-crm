<?php

namespace App\Http\Controllers\Admin\Geo;

use App\Actions\Geo\SaveSettlement;
use App\Actions\Geo\TransferChildren;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Geo\SettlementRequest;
use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\SettlementPostalCode;
use App\Support\Admin\Abilities;
use App\Support\Admin\ActivityPresenter;
use App\Support\Admin\ListQuery;
use App\Support\Admin\PageNumber;
use App\Support\Admin\PermissionChecker;
use App\Support\Admin\Toast;
use App\Support\Geo\GeoAbilities;
use App\Support\Geo\GeoText;
use App\Support\Geo\Lookup;
use App\Support\Geo\ParentFilter;
use App\Support\Geo\SettlementSearch;
use App\Support\Translations\TranslationSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The list, the page and the forms of settlements, with their alternative
 * names and postal codes edited in the same form.
 *
 * Permissions are checked by the admin.can middleware of each route.
 */
class SettlementController extends Controller
{
    public const int PER_PAGE = 25;

    public function index(Request $request, PermissionChecker $can): Response|RedirectResponse
    {
        $list = ListQuery::fromRequest($request, ['name'], ['country' => null, 'region' => null, 'district' => null]);
        $term = GeoText::normalize($list->search);
        $filtered = ParentFilter::apply(Settlement::query(), $list->filter('country'), 'country_id');
        $filtered = ParentFilter::apply($filtered, $list->filter('region'), 'region_id');
        $filtered = ParentFilter::apply($filtered, $list->filter('district'), 'district_id');
        $query = SettlementSearch::apply($filtered->clone(), $term)->with(['country', 'region', 'district']);
        TranslationSearch::orderBy($query, 'name', $list->direction);

        $items = $query->paginate(self::PER_PAGE)->withQueryString();
        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        $abilities = GeoAbilities::for('settlements');

        return Inertia::render('Admin/Geo/Settlements/Index', [
            'title' => __('ui.geo.settlements.title'),
            'abilities' => Abilities::resolve($can, [
                'create' => $abilities['create'],
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
                'trash' => $abilities['trash'],
            ]),
            'createUrl' => route('admin.geo.settlements.create'),
            'trashUrl' => route('admin.geo.settlements.trash.index'),
            'items' => $items->through(fn (Settlement $settlement): array => [
                'id' => $settlement->id,
                'name' => $settlement->name->get(),
                'label' => $settlement->label(),
                'kind' => $settlement->kind?->get(),
                'district' => $settlement->district?->name->get(),
                'region' => $settlement->region?->name->get(),
                'country' => $settlement->country->name->get(),
                'showUrl' => route('admin.geo.settlements.show', $settlement),
                'editUrl' => route('admin.geo.settlements.edit', $settlement),
                'destroyUrl' => route('admin.geo.settlements.destroy', $settlement->id),
            ]),
            'search' => $list->search,
            'otherLocaleCounts' => TranslationSearch::otherLocaleCounts(
                SettlementSearch::withoutAliasMatches($filtered->clone(), $term),
                'name',
                $term,
            ),
            'filterValues' => [
                'country' => ParentFilter::value('countries', $list->filter('country')),
                'region' => ParentFilter::value('regions', $list->filter('region')),
                'district' => ParentFilter::value('districts', $list->filter('district')),
            ],
            'lookupUrls' => self::lookupUrls(),
        ]);
    }

    public function show(Settlement $settlement, PermissionChecker $can): Response
    {
        $abilities = GeoAbilities::for('settlements');
        $settlement->load(['country', 'region', 'district']);

        return Inertia::render('Admin/Geo/Settlements/Show', [
            'title' => $settlement->label(),
            'settlement' => [
                'name' => $settlement->name->toArray(),
                'kind' => $settlement->kind?->toArray(),
                'kind_short' => $settlement->kind_short?->toArray(),
                'country' => $settlement->country->name->get(),
                'region' => $settlement->region?->name->get(),
                'district' => $settlement->district?->name->get(),
                ...$this->parts($settlement),
            ],
            'history' => ActivityPresenter::for($settlement, [
                'name' => 'ui.geo.settlements.fields.name',
                'kind' => 'ui.geo.settlements.fields.kind',
                'kind_short' => 'ui.geo.settlements.fields.kind_short',
                'country_id' => 'ui.geo.settlements.fields.country_id',
                'region_id' => 'ui.geo.settlements.fields.region_id',
                'district_id' => 'ui.geo.settlements.fields.district_id',
                'aliases' => 'ui.geo.history.aliases',
                'postal_codes' => 'ui.geo.history.postal_codes',
                'primary_postal_code' => 'ui.geo.history.primary_postal_code',
            ], [
                'country_id' => Country::class,
                'region_id' => Region::class,
                'district_id' => District::class,
            ]),
            'abilities' => Abilities::resolve($can, [
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
            ]),
            'editUrl' => route('admin.geo.settlements.edit', $settlement),
            'destroyUrl' => route('admin.geo.settlements.destroy', $settlement->id),
            'listUrl' => route('admin.geo.settlements.index'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Geo/Settlements/Create', [
            'title' => __('ui.geo.settlements.create'),
            'action' => route('admin.geo.settlements.store'),
            'listUrl' => route('admin.geo.settlements.index'),
            'settlement' => [
                'name' => [],
                'kind' => [],
                'kind_short' => [],
                'country_id' => null,
                'region_id' => null,
                'district_id' => null,
                'aliases' => [],
                'postal_codes' => [],
            ],
            'choices' => ['country' => null, 'region' => null, 'district' => null],
            'lookupUrls' => self::lookupUrls(),
        ]);
    }

    public function store(SettlementRequest $request, SaveSettlement $save): RedirectResponse
    {
        $settlement = $save->handle(null, $request->settlement(), $request->aliases(), $request->postalCodes());

        return $this->saved($settlement);
    }

    public function edit(Settlement $settlement): Response
    {
        return Inertia::render('Admin/Geo/Settlements/Edit', [
            'title' => __('ui.form.editTitle', ['title' => $settlement->name->get()]),
            'action' => route('admin.geo.settlements.update', $settlement),
            'listUrl' => route('admin.geo.settlements.index'),
            'showUrl' => route('admin.geo.settlements.show', $settlement),
            'settlement' => [
                'name' => $settlement->name->toArray(),
                'kind' => $settlement->kind?->toArray() ?? [],
                'kind_short' => $settlement->kind_short?->toArray() ?? [],
                'country_id' => $settlement->country_id,
                'region_id' => $settlement->region_id,
                'district_id' => $settlement->district_id,
                ...$this->parts($settlement),
            ],
            'choices' => [
                'country' => Lookup::show('countries', $settlement->country_id),
                'region' => $settlement->region_id === null ? null : Lookup::show('regions', $settlement->region_id),
                'district' => $settlement->district_id === null ? null : Lookup::show('districts', $settlement->district_id),
            ],
            'lookupUrls' => self::lookupUrls(),
        ]);
    }

    public function update(SettlementRequest $request, Settlement $settlement, SaveSettlement $save): RedirectResponse
    {
        $settlement = $save->handle($settlement, $request->settlement(), $request->aliases(), $request->postalCodes(), $request->confirmedTransfer(), $moved);
        $response = $this->saved($settlement);

        if ($moved !== null && $moved !== []) {
            Toast::push(Toast::INFO, __('geo.transfer.done', ['items' => TransferChildren::describe($moved)]));
        }

        return $response;
    }

    /**
     * The alternative names and the postal codes, in their order.
     *
     * @return array{aliases: list<string>, postal_codes: list<array{code: string, primary: bool}>}
     */
    private function parts(Settlement $settlement): array
    {
        return [
            'aliases' => $settlement->aliases()->pluck('name')->all(),
            'postal_codes' => $settlement->postalCodes()->get()
                ->map(fn (SettlementPostalCode $code): array => ['code' => $code->code, 'primary' => $code->is_primary])
                ->all(),
        ];
    }

    /**
     * @return array{country: string, region: string, district: string}
     */
    private static function lookupUrls(): array
    {
        return [
            'country' => ParentFilter::lookupUrl('countries'),
            'region' => ParentFilter::lookupUrl('regions'),
            'district' => ParentFilter::lookupUrl('districts'),
        ];
    }

    /**
     * Back to the list with a toast that names the settlement.
     */
    private function saved(Settlement $settlement): RedirectResponse
    {
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $settlement->label()]));

        return redirect()->route('admin.geo.settlements.index');
    }
}
