<?php

namespace App\Http\Controllers\Admin\Dictionaries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Dictionaries\CargoTypeRequest;
use App\Models\CargoType;
use App\Support\Admin\Abilities;
use App\Support\Admin\ListQuery;
use App\Support\Admin\PageNumber;
use App\Support\Admin\PermissionChecker;
use App\Support\Admin\Toast;
use App\Support\Database\ActiveRecordLock;
use App\Support\Translations\TranslationSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The list and the forms of cargo types.
 */
class CargoTypeController extends Controller
{
    public const int PER_PAGE = 25;

    /**
     * Columns the list may be sorted by.
     *
     * @var list<string>
     */
    private const array SORTABLE = ['name'];

    public function index(Request $request, PermissionChecker $can): Response|RedirectResponse
    {
        Gate::authorize('viewAny', CargoType::class);

        $list = ListQuery::fromRequest($request, self::SORTABLE, []);
        $query = TranslationSearch::whereContains(CargoType::query(), 'name', $list->search);
        TranslationSearch::orderBy($query, 'name', $list->direction)->orderBy('id', $list->direction);

        $items = $query->paginate(self::PER_PAGE)->withQueryString();
        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        return Inertia::render('Admin/Dictionaries/CargoTypes/Index', [
            'title' => __('ui.dictionaries.cargo_types.title'),
            'abilities' => Abilities::resolve($can, [
                'create' => 'cargo-types.create',
                'update' => 'cargo-types.update',
                'delete' => 'cargo-types.delete',
                'trash' => 'cargo-types.trash',
            ]),
            'createUrl' => route('admin.cargo-types.create'),
            'trashUrl' => route('admin.cargo-types.trash.index'),
            'items' => $items->through(fn (CargoType $type): array => [
                'id' => $type->id,
                'name' => $type->name->get(),
                'editUrl' => route('admin.cargo-types.edit', $type),
                'destroyUrl' => route('admin.cargo-types.destroy', $type->id),
            ]),
            'search' => $list->search,
            'otherLocaleCounts' => TranslationSearch::otherLocaleCounts(CargoType::query(), 'name', $list->search),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', CargoType::class);

        return Inertia::render('Admin/Dictionaries/CargoTypes/Create', [
            'title' => __('ui.dictionaries.cargo_types.create'),
            'action' => route('admin.cargo-types.store'),
            'listUrl' => route('admin.cargo-types.index'),
            'cargoType' => ['name' => []],
        ]);
    }

    public function store(CargoTypeRequest $request): RedirectResponse
    {
        $type = CargoType::create($request->validated());

        return $this->saved($type);
    }

    public function edit(CargoType $cargoType): Response
    {
        Gate::authorize('update', $cargoType);

        return Inertia::render('Admin/Dictionaries/CargoTypes/Edit', [
            'title' => __('ui.form.editTitle', ['title' => $cargoType->name->get()]),
            'action' => route('admin.cargo-types.update', $cargoType),
            'listUrl' => route('admin.cargo-types.index'),
            'cargoType' => ['name' => $cargoType->name->toArray()],
        ]);
    }

    public function update(CargoTypeRequest $request, CargoType $cargoType): RedirectResponse
    {
        DB::transaction(function () use ($request, $cargoType): void {
            ActiveRecordLock::record($cargoType);
            $cargoType->update($request->validated());
        });

        return $this->saved($cargoType);
    }

    /**
     * Back to the list with a toast that names the record.
     */
    private function saved(CargoType $type): RedirectResponse
    {
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $type->name->get()]));

        return redirect()->route('admin.cargo-types.index');
    }
}
