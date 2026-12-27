<?php

namespace App\Http\Controllers\Admin\Dictionaries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Dictionaries\DeliveryTypeRequest;
use App\Models\DeliveryType;
use App\Support\Admin\Abilities;
use App\Support\Admin\CodeSearch;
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
 * The list and the forms of delivery types.
 */
class DeliveryTypeController extends Controller
{
    public const int PER_PAGE = 25;

    /**
     * Columns the list may be sorted by.
     *
     * @var list<string>
     */
    private const array SORTABLE = ['code', 'name'];

    public function index(Request $request, PermissionChecker $can): Response|RedirectResponse
    {
        Gate::authorize('viewAny', DeliveryType::class);

        $list = ListQuery::fromRequest($request, self::SORTABLE, []);
        $query = CodeSearch::apply(DeliveryType::query(), $list->search);

        match ($list->sort) {
            'name' => TranslationSearch::orderBy($query, 'name', $list->direction)->orderBy('id', $list->direction),
            'code' => $query->orderByRaw('code COLLATE "C" '.$list->direction)->orderBy('id', $list->direction),
            default => $query->ordered(),
        };

        $items = $query->paginate(self::PER_PAGE)->withQueryString();
        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        return Inertia::render('Admin/Dictionaries/DeliveryTypes/Index', [
            'title' => __('ui.dictionaries.delivery_types.title'),
            'abilities' => Abilities::resolve($can, [
                'create' => 'delivery-types.create',
                'update' => 'delivery-types.update',
                'delete' => 'delivery-types.delete',
                'trash' => 'delivery-types.trash',
            ]),
            'createUrl' => route('admin.delivery-types.create'),
            'trashUrl' => route('admin.delivery-types.trash.index'),
            'items' => $items->through(fn (DeliveryType $type): array => [
                'id' => $type->id,
                'code' => $type->code,
                'name' => $type->name->get(),
                'editUrl' => route('admin.delivery-types.edit', $type),
                'destroyUrl' => route('admin.delivery-types.destroy', $type->id),
            ]),
            'search' => $list->search,
            'otherLocaleCounts' => TranslationSearch::otherLocaleCounts(DeliveryType::query(), 'name', $list->search),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', DeliveryType::class);

        return Inertia::render('Admin/Dictionaries/DeliveryTypes/Create', [
            'title' => __('ui.dictionaries.delivery_types.create'),
            'action' => route('admin.delivery-types.store'),
            'listUrl' => route('admin.delivery-types.index'),
            'deliveryType' => ['name' => [], 'code' => ''],
            'codeLocked' => false,
        ]);
    }

    public function store(DeliveryTypeRequest $request): RedirectResponse
    {
        $type = DeliveryType::create($request->validated());

        return $this->saved($type);
    }

    public function edit(DeliveryType $deliveryType): Response
    {
        Gate::authorize('update', $deliveryType);

        return Inertia::render('Admin/Dictionaries/DeliveryTypes/Edit', [
            'title' => __('ui.form.editTitle', ['title' => $deliveryType->name->get()]),
            'action' => route('admin.delivery-types.update', $deliveryType),
            'listUrl' => route('admin.delivery-types.index'),
            'deliveryType' => [
                'name' => $deliveryType->name->toArray(),
                'code' => $deliveryType->code,
            ],
            'codeLocked' => true,
        ]);
    }

    public function update(DeliveryTypeRequest $request, DeliveryType $deliveryType): RedirectResponse
    {
        DB::transaction(function () use ($request, $deliveryType): void {
            ActiveRecordLock::record($deliveryType);
            $deliveryType->update($request->validated());
        });

        return $this->saved($deliveryType);
    }

    /**
     * Back to the list with a toast that names the record.
     */
    private function saved(DeliveryType $type): RedirectResponse
    {
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $type->name->get()]));

        return redirect()->route('admin.delivery-types.index');
    }
}
