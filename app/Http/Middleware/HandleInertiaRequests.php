<?php

namespace App\Http\Middleware;

use App\Support\Admin\Menu\MenuResolver;
use App\Support\Admin\Menu\ResolvedMenu;
use App\Support\Admin\PermissionChecker;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $menu = null;
        $resolveMenu = function () use (&$menu, $request): ResolvedMenu {
            return $menu ??= app(MenuResolver::class)->resolve($request, app(PermissionChecker::class));
        };

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
                'version' => config('app.version'),
                'localeUrl' => route('admin.locale.update', absolute: false),
            ],
            'menu' => fn (): array => $resolveMenu()->sections,
            'breadcrumbs' => fn (): array => $resolveMenu()->breadcrumbs,
            'locale' => app()->getLocale(),
            'locales' => config('app.locales'),
        ];
    }
}
