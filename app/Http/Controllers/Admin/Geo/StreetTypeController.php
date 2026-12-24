<?php

namespace App\Http\Controllers\Admin\Geo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Geo\StreetTypeRequest;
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
use App\Support\Translations\TranslationSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The list, the page and the forms of street types.
 *
 * Permissions are checked by the admin.can middleware of each route.
 */
class StreetTypeController extends Controller
{
    public const int PER_PAGE = 25;

    public function index(Request $request, PermissionChecker $can): Response|RedirectResponse
    {
        $list = ListQuery::fromRequest($request, ['name'], []);
        $term = GeoText::normalize($list->search);
        $query = TranslationSearch::whereContains(StreetType::query(), 'name', $term);
        TranslationSearch::orderBy($query, 'name', $list->direction);

        $items = $query->paginate(self::PER_PAGE)->withQueryString();
        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        $abilities = GeoAbilities::for('street-types');

        return Inertia::render('Admin/Geo/StreetTypes/Index', [
            'title' => __('ui.geo.street_types.title'),
            'abilities' => Abilities::resolve($can, [
                'create' => $abilities['create'],
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
                'trash' => $abilities['trash'],
            ]),
            'createUrl' => route('admin.geo.street-types.create'),
            'trashUrl' => route('admin.geo.street-types.trash.index'),
            'items' => $items->through(fn (StreetType $streetType): array => [
                'id' => $streetType->id,
                'name' => $streetType->name->get(),
                'short_name' => $streetType->short_name->get(),
                'showUrl' => route('admin.geo.street-types.show', $streetType),
                'editUrl' => route('admin.geo.street-types.edit', $streetType),
                'destroyUrl' => route('admin.geo.street-types.destroy', $streetType->id),
            ]),
            'search' => $list->search,
            'otherLocaleCounts' => TranslationSearch::otherLocaleCounts(StreetType::query(), 'name', $term),
        ]);
    }

    public function show(StreetType $streetType, PermissionChecker $can): Response
    {
        $abilities = GeoAbilities::for('street-types');

        return Inertia::render('Admin/Geo/StreetTypes/Show', [
            'title' => $streetType->label(),
            'streetType' => self::fields($streetType),
            'history' => ActivityPresenter::for($streetType, [
                'name' => 'ui.geo.street_types.fields.name',
                'short_name' => 'ui.geo.street_types.fields.short_name',
            ]),
            'abilities' => Abilities::resolve($can, [
                'update' => $abilities['update'],
                'delete' => $abilities['delete'],
            ]),
            'editUrl' => route('admin.geo.street-types.edit', $streetType),
            'destroyUrl' => route('admin.geo.street-types.destroy', $streetType->id),
            'listUrl' => route('admin.geo.street-types.index'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Geo/StreetTypes/Create', [
            'title' => __('ui.geo.street_types.create'),
            'action' => route('admin.geo.street-types.store'),
            'listUrl' => route('admin.geo.street-types.index'),
            'streetType' => ['name' => [], 'short_name' => []],
        ]);
    }

    public function store(StreetTypeRequest $request): RedirectResponse
    {
        $streetType = $request->saving(fn (): StreetType => StreetType::create($request->validated()));

        return $this->saved($streetType);
    }

    public function edit(StreetType $streetType): Response
    {
        return Inertia::render('Admin/Geo/StreetTypes/Edit', [
            'title' => __('ui.form.editTitle', ['title' => $streetType->name->get()]),
            'action' => route('admin.geo.street-types.update', $streetType),
            'listUrl' => route('admin.geo.street-types.index'),
            'showUrl' => route('admin.geo.street-types.show', $streetType),
            'streetType' => self::fields($streetType),
        ]);
    }

    public function update(StreetTypeRequest $request, StreetType $streetType): RedirectResponse
    {
        $request->saving(function () use ($request, $streetType): void {
            ActiveRecordLock::record($streetType);
            $streetType->update($request->validated());
        });

        return $this->saved($streetType);
    }

    /**
     * @return array{name: array<string, string>, short_name: array<string, string>}
     */
    private static function fields(StreetType $streetType): array
    {
        return [
            'name' => $streetType->name->toArray(),
            'short_name' => $streetType->short_name->toArray(),
        ];
    }

    /**
     * Back to the list with a toast that names the street type.
     */
    private function saved(StreetType $streetType): RedirectResponse
    {
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $streetType->name->get()]));

        return redirect()->route('admin.geo.street-types.index');
    }
}
