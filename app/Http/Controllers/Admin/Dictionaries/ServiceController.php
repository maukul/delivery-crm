<?php

namespace App\Http\Controllers\Admin\Dictionaries;

use App\Enums\ServiceScope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Dictionaries\ServiceRequest;
use App\Models\Currency;
use App\Models\Service;
use App\Support\Admin\Abilities;
use App\Support\Admin\CodeSearch;
use App\Support\Admin\ListQuery;
use App\Support\Admin\PageNumber;
use App\Support\Admin\PermissionChecker;
use App\Support\Admin\Toast;
use App\Support\Translations\TranslationSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The list and the forms of services.
 */
class ServiceController extends Controller
{
    public const int PER_PAGE = 25;

    /**
     * The volumetric factor a new service starts with, in kilograms per cubic metre.
     */
    public const int DEFAULT_VOLUMETRIC_FACTOR = 250;

    /**
     * Columns the list may be sorted by.
     *
     * @var list<string>
     */
    private const array SORTABLE = ['position', 'name', 'code'];

    public function index(Request $request, PermissionChecker $can): Response|RedirectResponse
    {
        Gate::authorize('viewAny', Service::class);

        $currencies = $this->currencyFilterOptions();
        $list = ListQuery::fromRequest($request, self::SORTABLE, [
            'scope' => array_column(ServiceScope::cases(), 'value'),
            'currency' => array_map(fn (array $option): string => (string) $option['value'], $currencies),
            'widget' => ['1', '0'],
        ]);
        $filtered = $this->applyFilter(Service::query(), $list);
        $query = CodeSearch::apply($filtered->clone(), $list->search)->with('currency');

        match ($list->sort) {
            'position' => TranslationSearch::orderBy($query->orderBy('position', $list->direction), 'name', $list->direction)->orderBy('id', $list->direction),
            'name' => TranslationSearch::orderBy($query, 'name', $list->direction)->orderBy('id', $list->direction),
            'code' => $query->orderByRaw('code COLLATE "C" '.$list->direction)->orderBy('id', $list->direction),
            default => $query->ordered()->orderBy('id'),
        };

        $items = $query->paginate(self::PER_PAGE)->withQueryString();
        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        return Inertia::render('Admin/Dictionaries/Services/Index', [
            'title' => __('ui.dictionaries.services.title'),
            'abilities' => Abilities::resolve($can, [
                'create' => 'services.create',
                'update' => 'services.update',
                'delete' => 'services.delete',
                'trash' => 'services.trash',
            ]),
            'createUrl' => route('admin.services.create'),
            'trashUrl' => route('admin.services.trash.index'),
            'items' => $items->through(fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name->get(),
                'code' => $service->code,
                'scope' => $service->scope->label(),
                'currencyCode' => $service->currency->code,
                'volumetricFactor' => (float) $service->volumetric_factor,
                'showInWidget' => $service->show_in_widget,
                'position' => $service->position,
                'editUrl' => route('admin.services.edit', $service),
                'destroyUrl' => route('admin.services.destroy', $service->id),
            ]),
            'search' => $list->search,
            'otherLocaleCounts' => TranslationSearch::otherLocaleCounts($filtered, 'name', $list->search),
            'filters' => [
                'scopes' => self::scopeOptions(),
                'currencies' => $currencies,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Service::class);

        return Inertia::render('Admin/Dictionaries/Services/Create', [
            'title' => __('ui.dictionaries.services.create'),
            'action' => route('admin.services.store'),
            'listUrl' => route('admin.services.index'),
            'service' => [
                'name' => [],
                'code' => '',
                'scope' => null,
                'currency_id' => null,
                'volumetric_factor' => self::DEFAULT_VOLUMETRIC_FACTOR,
                'show_in_widget' => false,
                'position' => Service::nextPosition(),
            ],
            'codeLocked' => false,
            ...$this->formOptions(),
        ]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $service = Service::create($request->validated());

        return $this->saved($service);
    }

    public function edit(Service $service): Response
    {
        Gate::authorize('update', $service);

        return Inertia::render('Admin/Dictionaries/Services/Edit', [
            'title' => __('ui.form.editTitle', ['title' => $service->name->get()]),
            'action' => route('admin.services.update', $service),
            'listUrl' => route('admin.services.index'),
            'service' => [
                'name' => $service->name->toArray(),
                'code' => $service->code,
                'scope' => $service->scope->value,
                'currency_id' => $service->currency_id,
                'volumetric_factor' => (float) $service->volumetric_factor,
                'show_in_widget' => $service->show_in_widget,
                'position' => $service->position,
            ],
            'codeLocked' => true,
            ...$this->formOptions(),
        ]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated());

        return $this->saved($service);
    }

    /**
     * Back to the list with a toast that names the record.
     */
    private function saved(Service $service): RedirectResponse
    {
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $service->name->get()]));

        return redirect()->route('admin.services.index');
    }

    /**
     * @param  Builder<Service>  $query
     * @return Builder<Service>
     */
    private function applyFilter(Builder $query, ListQuery $list): Builder
    {
        $scope = $list->filter('scope');
        $currency = $list->filter('currency');
        $widget = $list->filter('widget');

        return $query
            ->when($scope !== null, fn (Builder $query) => $query->where('scope', $scope))
            ->when($currency !== null, fn (Builder $query) => $query->where('currency_id', (int) $currency))
            ->when($widget !== null, fn (Builder $query) => $query->where('show_in_widget', $widget === '1'));
    }

    /**
     * Choices of the form: the scopes and the currencies a service may use.
     *
     * @return array{scopes: list<array{value: string, label: string}>, currencies: list<array{value: int, label: string}>}
     */
    private function formOptions(): array
    {
        return [
            'scopes' => self::scopeOptions(),
            'currencies' => Currency::selectableQuery()->ordered()->get()
                ->map(fn (Currency $currency): array => ['value' => $currency->id, 'label' => $currency->optionLabel()])
                ->all(),
        ];
    }

    /**
     * Every currency outside the trash, the inactive ones too, since services may still use them.
     *
     * @return list<array{value: int, label: string}>
     */
    private function currencyFilterOptions(): array
    {
        return Currency::query()->ordered()->get()
            ->map(fn (Currency $currency): array => ['value' => $currency->id, 'label' => $currency->code])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private static function scopeOptions(): array
    {
        return array_map(
            fn (ServiceScope $scope): array => ['value' => $scope->value, 'label' => $scope->label()],
            ServiceScope::cases(),
        );
    }
}
