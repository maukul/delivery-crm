<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Trash\ForceDeleteFromTrash;
use App\Actions\Trash\MoveToTrash;
use App\Actions\Trash\RestoreFromTrash;
use App\Exceptions\TrashActionDenied;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrashIndexRequest;
use App\Models\Contracts\HasTrash;
use App\Support\Admin\PageNumber;
use App\Support\Admin\Toast;
use App\Support\Translations\TranslationSearch;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

/**
 * The trash of any entity registered with Route::trash(). The route carries
 * the model class as `trashModel`, the resource name as `trashResource` and
 * a numeric `id`; they are read by name because Laravel passes scalar route
 * parameters to controller methods by position.
 */
class TrashController extends Controller
{
    public const PER_PAGE = 25;

    /**
     * The column the trash shows and searches.
     */
    private const TITLE_COLUMN = 'name';

    /**
     * List the records in the trash, newest deletions first. A page number
     * out of range redirects to the nearest page.
     */
    public function index(TrashIndexRequest $request): Response|RedirectResponse
    {
        $search = $request->search();
        $query = $this->model($request)::queryInTrash();
        $otherLocaleCounts = TranslationSearch::otherLocaleCounts($query, self::TITLE_COLUMN, $search);

        $items = TranslationSearch::whereContains($query, self::TITLE_COLUMN, $search)
            ->orderByDesc($query->qualifyColumn('deleted_at'))
            ->orderByDesc($query->getModel()->getQualifiedKeyName())
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        $items = $items->through(fn (Model&HasTrash $record): array => [
            'id' => $record->getKey(),
            'title' => $record->trashTitle(),
            'deleted_at' => $this->timestamp($record->getAttribute('deleted_at')),
        ]);

        return Inertia::render('Admin/Trash/Index', [
            'resource' => $request->route('trashResource'),
            'items' => $items,
            'search' => $search,
            'otherLocaleCounts' => $otherLocaleCounts,
        ]);
    }

    /**
     * Move an active record to the trash.
     */
    public function destroy(Request $request, MoveToTrash $action): RedirectResponse
    {
        return $this->attempt(fn () => $action->handle($this->model($request), $this->id($request)), 'trash.moved');
    }

    /**
     * Return a record from the trash.
     */
    public function restore(Request $request, RestoreFromTrash $action): RedirectResponse
    {
        return $this->attempt(fn () => $action->handle($this->model($request), $this->id($request)), 'trash.restored');
    }

    /**
     * Remove a record in the trash for good.
     */
    public function forceDelete(Request $request, ForceDeleteFromTrash $action): RedirectResponse
    {
        return $this->attempt(fn () => $action->handle($this->model($request), $this->id($request)), 'trash.deleted');
    }

    /**
     * The model class the route was registered for.
     *
     * @return class-string<Model&HasTrash>
     *
     * @throws LogicException when the route does not name a trash model
     */
    private function model(Request $request): string
    {
        $model = $request->route('trashModel');

        if (! is_string($model) || ! is_subclass_of($model, Model::class) || ! is_subclass_of($model, HasTrash::class)) {
            throw new LogicException('Trash routes must name a model that implements '.HasTrash::class.'.');
        }

        return $model;
    }

    /**
     * The record id; the route accepts digits only.
     */
    private function id(Request $request): int
    {
        return (int) $request->route('id');
    }

    /**
     * Run a trash action and go back with a toast about it.
     *
     * @param  Closure(): (Model&HasTrash)  $action
     */
    private function attempt(Closure $action, string $successKey): RedirectResponse
    {
        try {
            $record = $action();
        } catch (TrashActionDenied $denial) {
            Toast::push(Toast::ERROR, $denial->translatedMessage());

            return back();
        }

        Toast::push(Toast::SUCCESS, __($successKey, ['title' => $record->trashTitle()]));

        return back();
    }

    private function timestamp(mixed $value): ?string
    {
        return $value instanceof CarbonInterface ? $value->toIso8601String() : null;
    }
}
