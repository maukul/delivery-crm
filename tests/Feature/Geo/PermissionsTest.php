<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use App\Support\Admin\PermissionChecker;
use App\Support\Geo\GeoAbilities;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Support\Admin\FakePermissions;

/**
 * Resources whose pages and actions are routed so far.
 */
const ROUTED_GEO_RESOURCES = ['countries', 'regions', 'districts', 'settlements', 'street-types', 'streets'];

/**
 * The action of each route of a resource and the permission it needs.
 */
const GEO_ROUTE_ACTIONS = [
    'index' => 'view',
    'show' => 'view',
    'create' => 'create',
    'store' => 'create',
    'edit' => 'update',
    'update' => 'update',
    'destroy' => 'delete',
    'trash.index' => 'trash',
    'trash.restore' => 'restore',
    'trash.force-delete' => 'force-delete',
];

/**
 * Tables whose rows must stay as they are after a refused request.
 */
const GEO_TABLES = ['countries', 'regions', 'districts', 'settlements', 'activity_log'];

/**
 * Every route of the routed resources as [resource, route action, permission action].
 *
 * @return array<string, array{string, string, string}>
 */
function geoRouteCases(): array
{
    $cases = [];

    foreach (ROUTED_GEO_RESOURCES as $resource) {
        foreach (GEO_ROUTE_ACTIONS as $routeAction => $permissionAction) {
            $cases["{$resource}.{$routeAction}"] = [$resource, $routeAction, $permissionAction];
        }
    }

    return $cases;
}

/**
 * An active record of the resource and one in the trash, without children,
 * so every action could go through once allowed.
 *
 * @return array{active: Model, trashed: Model}
 */
function geoRecords(string $resource): array
{
    $factory = match ($resource) {
        'countries' => Country::factory(),
        'regions' => Region::factory(),
        'districts' => District::factory(),
        'settlements' => Settlement::factory(),
        'street-types' => StreetType::factory(),
        'streets' => Street::factory(),
    };

    $trashed = $factory->create();
    $trashed->delete();

    return ['active' => $factory->create(), 'trashed' => $trashed];
}

/**
 * The address of a route with its parameters filled: the trash routes take
 * the record in the trash, the others the active one.
 *
 * @param  array{active: Model, trashed: Model}  $records
 */
function geoRouteAddress(Illuminate\Routing\Route $route, array $records): string
{
    $record = str_contains($route->getName() ?? '', '.trash.') ? $records['trashed'] : $records['active'];

    return '/'.preg_replace('/\{[a-z_]+\}/', (string) $record->getKey(), $route->uri());
}

/**
 * Every row of the geography tables, the trash included.
 *
 * @return array<string, list<mixed>>
 */
function geoTableRows(): array
{
    return array_combine(GEO_TABLES, array_map(
        fn (string $table): array => DB::table($table)->orderBy('id')->get()->map(fn (object $row) => (array) $row)->all(),
        GEO_TABLES,
    ));
}

it('refuses each action without its permission and changes nothing', function (string $resource, string $routeAction, string $permissionAction) {
    $route = Route::getRoutes()->getByName("admin.geo.{$resource}.{$routeAction}");
    expect($route)->not->toBeNull();

    $records = geoRecords($resource);
    $permission = GeoAbilities::for($resource)[$permissionAction];
    $others = array_values(array_diff(GeoAbilities::all(), [$permission]));
    $address = geoRouteAddress($route, $records);
    $method = $route->methods()[0];
    $before = geoTableRows();

    $this->app->instance(PermissionChecker::class, new FakePermissions($others));
    $this->call($method, $address, ['name' => ['uk' => 'Нова назва']])->assertForbidden();

    expect(geoTableRows())->toBe($before);

    $this->app->instance(PermissionChecker::class, new FakePermissions([$permission]));
    expect($this->call($method, $address, ['name' => ['uk' => 'Нова назва']])->status())->not->toBe(403);
})->with(geoRouteCases());

it('covers every page and action route of geography', function () {
    $routed = collect(Route::getRoutes()->getRoutesByName())
        ->keys()
        ->filter(fn (string $name) => Str::startsWith($name, 'admin.geo.') && ! Str::startsWith($name, 'admin.geo.lookup.'))
        ->map(fn (string $name) => Str::after($name, 'admin.geo.'))
        ->sort()
        ->values()
        ->all();

    expect($routed)->toBe(collect(geoRouteCases())->keys()->sort()->values()->all());
});

it('leaves only reading open to all staff among the lookup routes', function () {
    $writing = collect(Route::getRoutes()->getRoutesByName())
        ->filter(fn (Illuminate\Routing\Route $route, string $name) => Str::startsWith($name, 'admin.geo.lookup.') && ! in_array('GET', $route->methods(), true))
        ->map(fn (Illuminate\Routing\Route $route) => array_values(array_filter(
            $route->gatherMiddleware(),
            fn (mixed $middleware) => is_string($middleware) && Str::startsWith($middleware, 'admin.can:'),
        )))
        ->all();

    expect($writing)->toBe(['admin.geo.lookup.settlements.store' => ['admin.can:'.GeoAbilities::QUICK_CREATE]]);
});
