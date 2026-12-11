<?php

namespace App\Providers;

use App\Http\Controllers\Admin\TrashController;
use App\Support\Admin\GrantAllPermissions;
use App\Support\Admin\PermissionChecker;
use App\Support\Database\ReferenceInspector;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ReferenceInspector::class);
        $this->app->bind(PermissionChecker::class, GrantAllPermissions::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerTrashRoutes();
    }

    /**
     * Route::trash(string $resource, class-string $model, int $perPage = 25, ?string $abilities = null)
     * registers the trash of an entity inside the admin route group:
     *
     * - GET    {resource}/trash              {resource}.trash.index
     * - PATCH  {resource}/trash/{id}/restore {resource}.trash.restore
     * - DELETE {resource}/trash/{id}         {resource}.trash.force-delete
     * - DELETE {resource}/{id}               {resource}.destroy
     *
     * Call it before Route::resource($resource, ...)->except('destroy') and
     * constrain the resource parameter with whereNumber(), so that `trash`
     * never reaches the show route. The model must implement HasTrash.
     *
     * $abilities is the prefix of the permission names, `$resource` when
     * left out: with `geo.countries` the routes ask for
     * `geo.countries.trash`, `.restore`, `.force-delete` and `.delete`
     * through the admin.can middleware.
     */
    private function registerTrashRoutes(): void
    {
        Route::macro('trash', function (string $resource, string $model, int $perPage = 25, ?string $abilities = null): void {
            $abilities ??= $resource;
            $permissions = $model::trashAbilities($abilities);

            Route::controller(TrashController::class)
                ->prefix($resource)
                ->name("{$resource}.")
                ->group(function () use ($abilities, $model, $perPage, $permissions): void {
                    $routes = [
                        $permissions['trash'] => Route::get('trash', 'index')->name('trash.index'),
                        $permissions['restore'] => Route::patch('trash/{id}/restore', 'restore')->name('trash.restore'),
                        $permissions['force-delete'] => Route::delete('trash/{id}', 'forceDelete')->name('trash.force-delete'),
                        $permissions['delete'] => Route::delete('{id}', 'destroy')->name('destroy'),
                    ];

                    foreach ($routes as $permission => $route) {
                        $route->whereNumber('id')
                            ->middleware("admin.can:{$permission}")
                            ->defaults('trashModel', $model)
                            ->defaults('trashResource', $abilities)
                            ->defaults('trashPerPage', $perPage);
                    }
                });
        });
    }
}
