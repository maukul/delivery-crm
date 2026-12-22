<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Trash\ForceDeleteFromTrash;
use App\Actions\Trash\MoveToTrash;
use App\Actions\Trash\RestoreFromTrash;
use App\Exceptions\TrashActionDenied;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrashIndexRequest;
use App\Models\Contracts\HasTrash;
use App\Support\Admin\Abilities;
use App\Support\Admin\Menu\MenuItem;
use App\Support\Admin\Menu\MenuRegistry;
use App\Support\Admin\PageNumber;
use App\Support\Admin\PermissionChecker;
use App\Support\Admin\Toast;
use App\Support\Translations\TranslationSearch;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

/**
 * The trash of any entity registered with Route::trash(). The route carries
 * the model class as `trashModel`, the prefix of its permission names as
 * `trashResource`, the page size as `trashPerPage` and a numeric `id`; they
 * are read by name because Laravel passes scalar route parameters to
 * controller methods by position. The admin.can middleware of each route
 * has already checked the permission.
 */
class TrashController extends Controller
{
    /**
     * The column the trash shows and searches.
     */
    private const TITLE_COLUMN = 'name';

    /**
     * List the records in the trash, newest deletions first. A page number
     * out of range redirects to the nearest page.
     */
    public function index(TrashIndexRequest $request, MenuRegistry $menu, PermissionChecker $can): Response|RedirectResponse
    {
        $search = $request->search();
        $model = $this->model($request);
        $resource = $this->resource($request);
        $routes = $this->routePrefix($request);
        $term = $model::trashSearchTerm($search);
        $query = $model::queryTrashList();
        $unfiltered = $query->clone();
        $items = TranslationSearch::whereContains($query, self::TITLE_COLUMN, $term)
            ->orderByDesc($query->qualifyColumn('deleted_at'))
            ->orderByDesc($query->getModel()->getQualifiedKeyName())
            ->paginate($this->perPage($request))
            ->withQueryString();

        $pageUrl = PageNumber::normalize($request, $items);

        if ($pageUrl !== null) {
            return redirect($pageUrl);
        }

        $otherLocaleCounts = TranslationSearch::otherLocaleCounts($unfiltered, self::TITLE_COLUMN, $term);
        $items = $items->through(fn (Model&HasTrash $record): array => [
            'id' => $record->getKey(),
            'title' => $record->trashTitle(),
            'deleted_at' => $this->timestamp($record->getAttribute('deleted_at')),
            'restoreUrl' => route("{$routes}trash.restore", $record->getKey()),
            'forceDeleteUrl' => route("{$routes}trash.force-delete", $record->getKey()),
        ]);
        $permissions = $model::trashAbilities($resource);

        return Inertia::render('Admin/Trash/Index', [
            'title' => $this->title($menu, "{$routes}index"),
            'listUrl' => Route::has("{$routes}index") ? route("{$routes}index") : null,
            'abilities' => Abilities::resolve($can, [
                'restore' => $permissions['restore'],
                'forceDelete' => $permissions['force-delete'],
            ]),
            'resource' => $resource,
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
        return $this->attempt(
            $request,
            fn () => $action->handle($this->model($request), $this->id($request)),
            'trash.moved',
            self::localAddress($request, $request->input('redirect')),
        );
    }

    /**
     * Return a record from the trash.
     */
    public function restore(Request $request, RestoreFromTrash $action): RedirectResponse
    {
        return $this->attempt($request, fn () => $action->handle($this->model($request), $this->id($request)), 'trash.restored');
    }

    /**
     * Remove a record in the trash for good.
     */
    public function forceDelete(Request $request, ForceDeleteFromTrash $action): RedirectResponse
    {
        return $this->attempt($request, fn () => $action->handle($this->model($request), $this->id($request)), 'trash.deleted');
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

    private function resource(Request $request): string
    {
        $resource = $request->route('trashResource');

        if (! is_string($resource)) {
            throw new LogicException('Trash routes must name their resource.');
        }

        return $resource;
    }

    private function perPage(Request $request): int
    {
        $perPage = filter_var($request->route('trashPerPage'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($perPage === false) {
            throw new LogicException('Trash routes must set a positive page size.');
        }

        return $perPage;
    }

    /**
     * The name prefix shared by the routes of this trash and the entity list,
     * such as `admin.countries.`.
     */
    private function routePrefix(Request $request): string
    {
        $name = (string) $request->route()?->getName();

        if (! str_ends_with($name, 'trash.index')) {
            throw new LogicException('The trash list route must be named "<prefix>trash.index".');
        }

        return Str::beforeLast($name, 'trash.index');
    }

    /**
     * "Trash: <section>", where the section is the menu item of the entity
     * list; just "Trash" when the menu has no such item.
     */
    private function title(MenuRegistry $menu, string $listRoute): string
    {
        $item = array_find($menu->items(), fn (MenuItem $item) => $item->route === $listRoute);

        return $item === null
            ? __('ui.trash.untitled')
            : __('ui.trash.title', ['section' => __($item->label)]);
    }

    /**
     * The record id; the route accepts digits only.
     */
    private function id(Request $request): int
    {
        return (int) $request->route('id');
    }

    /**
     * Run a trash action and go back with a toast about it, or on success
     * to $successRedirect when one is given.
     *
     * A record that another window has already restored, deleted or moved to
     * the trash is not found. The admin client then goes back to the same
     * page with a warning; any other client gets the usual 404.
     *
     * @param  Closure(): (Model&HasTrash)  $action
     *
     * @throws ModelNotFoundException<Model> outside the admin client
     */
    private function attempt(Request $request, Closure $action, string $successKey, ?string $successRedirect = null): RedirectResponse
    {
        try {
            $record = $action();
        } catch (TrashActionDenied $denial) {
            Toast::push(Toast::ERROR, $denial->translatedMessage());

            return back();
        } catch (ModelNotFoundException $missing) {
            if (! $request->inertia()) {
                throw $missing;
            }

            Toast::push(Toast::WARNING, __('ui.trash.stale'));

            return back();
        }

        Toast::push(Toast::SUCCESS, __($successKey, ['title' => $record->trashTitle()]));

        return $successRedirect === null ? back() : redirect($successRedirect);
    }

    /**
     * An address on this site, such as `/admin/geo/countries` or the same
     * with this site's scheme and host, or null. The page of a record names
     * its list here: once the record is in the trash, going back would open
     * a page that is gone.
     */
    private static function localAddress(Request $request, mixed $address): ?string
    {
        if (! is_string($address)) {
            return null;
        }

        $site = $request->getSchemeAndHttpHost();

        if (str_starts_with($address, $site.'/')) {
            $address = substr($address, strlen($site));
        }

        return preg_match('#^/(?![/\\\\])#', $address) === 1 ? $address : null;
    }

    private function timestamp(mixed $value): ?string
    {
        return $value instanceof CarbonInterface ? $value->toIso8601String() : null;
    }
}
