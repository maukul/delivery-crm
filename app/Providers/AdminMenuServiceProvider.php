<?php

namespace App\Providers;

use App\Support\Admin\Menu\MenuRegistry;
use App\Support\Admin\Menu\MenuResolver;
use Illuminate\Support\ServiceProvider;

/**
 * Declares the admin menu. Domain sections add their entries in boot().
 */
class AdminMenuServiceProvider extends ServiceProvider
{
    /**
     * The registry starts with Home, so Home stays the first item whoever adds entries first.
     */
    public function register(): void
    {
        $this->app->singleton(MenuRegistry::class, function (): MenuRegistry {
            $menu = new MenuRegistry;

            $menu->section('main', 'ui.menu.sections.main')
                ->item('home', 'ui.home.title', 'house', 'admin.home');

            $menu->section('dictionaries', 'ui.menu.sections.dictionaries')
                ->item('services', 'ui.dictionaries.services.title', 'package', 'admin.services.index', 'services.view')
                ->item('delivery-types', 'ui.dictionaries.delivery_types.title', 'truck', 'admin.delivery-types.index', 'delivery-types.view')
                ->item('cargo-types', 'ui.dictionaries.cargo_types.title', 'boxes', 'admin.cargo-types.index', 'cargo-types.view')
                ->item('currencies', 'ui.dictionaries.currencies.title', 'coins', 'admin.currencies.index', 'currencies.view');

            return $menu;
        });

        $this->app->scoped(MenuResolver::class);
    }
}
