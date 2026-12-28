<?php

namespace App\Http\Controllers\Admin\Dictionaries;

use App\Exceptions\CurrencyInUse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Dictionaries\CurrencyRequest;
use App\Models\Currency;
use App\Support\Admin\Abilities;
use App\Support\Admin\CodeSearch;
use App\Support\Admin\ListQuery;
use App\Support\Admin\PageNumber;
use App\Support\Admin\PermissionChecker;
use App\Support\Admin\Toast;
use App\Support\Database\ActiveRecordLock;
use App\Support\Translations\TranslationSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The list and the forms of currencies.
 */
class CurrencyController extends Controller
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
        Gate::authorize('viewAny', Currency::class);

        $list = ListQuery::fromRequest($request, self::SORTABLE, ['active' => ['1', '0']]);
        $active = $list->filter('active');
        $filtered = Currency::query()->when($active !== null, fn (Builder $query) => $query->where('is_active', $active === '1'));
        $query = CodeSearch::apply($filtered->clone(), $list->search);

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

        return Inertia::render('Admin/Dictionaries/Currencies/Index', [
            'title' => __('ui.dictionaries.currencies.title'),
            'abilities' => Abilities::resolve($can, [
                'create' => 'currencies.create',
                'update' => 'currencies.update',
                'delete' => 'currencies.delete',
                'trash' => 'currencies.trash',
            ]),
            'createUrl' => route('admin.currencies.create'),
            'trashUrl' => route('admin.currencies.trash.index'),
            'items' => $items->through(fn (Currency $currency): array => [
                'id' => $currency->id,
                'code' => $currency->code,
                'name' => $currency->name->get(),
                'rate' => self::plainRate($currency->rate),
                'rateChangedAt' => $currency->rate_changed_at->toIso8601String(),
                'isActive' => $currency->is_active,
                'isBase' => $currency->isBase(),
                'editUrl' => route('admin.currencies.edit', $currency),
                'destroyUrl' => route('admin.currencies.destroy', $currency->id),
            ]),
            'search' => $list->search,
            'otherLocaleCounts' => TranslationSearch::otherLocaleCounts($filtered, 'name', $list->search),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Currency::class);

        return Inertia::render('Admin/Dictionaries/Currencies/Create', [
            'title' => __('ui.dictionaries.currencies.create'),
            'action' => route('admin.currencies.store'),
            'listUrl' => route('admin.currencies.index'),
            'currency' => [
                'name' => [],
                'code' => '',
                'rate' => null,
                'is_active' => true,
            ],
            'codeLocked' => false,
            'isBase' => false,
        ]);
    }

    public function store(CurrencyRequest $request): RedirectResponse
    {
        $currency = Currency::create($request->validated());

        return $this->saved($currency);
    }

    public function edit(Currency $currency): Response
    {
        Gate::authorize('update', $currency);

        return Inertia::render('Admin/Dictionaries/Currencies/Edit', [
            'title' => __('ui.form.editTitle', ['title' => $currency->name->get()]),
            'action' => route('admin.currencies.update', $currency),
            'listUrl' => route('admin.currencies.index'),
            'currency' => [
                'name' => $currency->name->toArray(),
                'code' => $currency->code,
                'rate' => self::plainRate($currency->rate),
                'is_active' => $currency->is_active,
            ],
            'codeLocked' => true,
            'isBase' => $currency->isBase(),
        ]);
    }

    public function update(CurrencyRequest $request, Currency $currency): RedirectResponse
    {
        try {
            // The lock comes before the model counts the services of the currency, so none is added after that.
            DB::transaction(function () use ($request, $currency): void {
                ActiveRecordLock::record($currency);
                $currency->update($request->validated());
            });
        } catch (CurrencyInUse $inUse) {
            throw ValidationException::withMessages(['is_active' => $inUse->translatedMessage()]);
        }

        return $this->saved($currency);
    }

    /**
     * Back to the list with a toast that names the record.
     */
    private function saved(Currency $currency): RedirectResponse
    {
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $currency->name->get()]));

        return redirect()->route('admin.currencies.index');
    }

    /**
     * The rate without trailing zeros: "41.200000" becomes "41.2", "1.000000" becomes "1".
     */
    private static function plainRate(string $rate): string
    {
        return rtrim(rtrim($rate, '0'), '.');
    }
}
