<?php

namespace App\Providers;

use App\Support\Admin\Menu\MenuRegistry;
use App\Support\Geo\GeoAbilities;
use Illuminate\Support\ServiceProvider;

/**
 * The «Geography» section of the admin menu: one entry per dictionary,
 * shown to staff who may view it.
 */
class GeoMenuServiceProvider extends ServiceProvider
{
    /**
     * Dictionaries in menu order: resource, title key and icon.
     *
     * @var list<array{string, string, string}>
     */
    private const array ENTRIES = [
        ['countries', 'ui.geo.countries.title', 'globe'],
        ['regions', 'ui.geo.regions.title', 'map'],
        ['districts', 'ui.geo.districts.title', 'layers'],
        ['settlements', 'ui.geo.settlements.title', 'building-2'],
        ['streets', 'ui.geo.streets.title', 'signpost'],
        ['street-types', 'ui.geo.street_types.title', 'list-checks'],
    ];

    public function boot(): void
    {
        $this->app->extend(MenuRegistry::class, function (MenuRegistry $menu): MenuRegistry {
            $section = $menu->section('geo', 'ui.menu.sections.geo');

            foreach (self::ENTRIES as [$resource, $label, $icon]) {
                $section->item("geo-{$resource}", $label, $icon, "admin.geo.{$resource}.index", GeoAbilities::for($resource)['view']);
            }

            return $menu;
        });
    }
}
