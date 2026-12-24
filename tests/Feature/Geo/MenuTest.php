<?php

use App\Support\Admin\Menu\MenuRegistry;
use App\Support\Admin\PermissionChecker;
use App\Support\Geo\GeoAbilities;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

/**
 * The «Geography» section of the menu the admin page passes.
 *
 * @return array<string, mixed>|null
 */
function geoMenuSection(Assert $page): ?array
{
    return collect($page->toArray()['props']['menu'])->firstWhere('key', 'geo');
}

it('lists the six geography dictionaries in their order with their own icons', function () {
    $this->get('/admin')
        ->assertInertia(function (Assert $page) {
            $section = geoMenuSection($page);

            expect($section['label'])->toBe('Географія')
                ->and(array_column($section['entries'], 'key'))->toBe(['geo-countries', 'geo-regions', 'geo-districts', 'geo-settlements', 'geo-streets', 'geo-street-types'])
                ->and(array_column($section['entries'], 'label'))->toBe(['Країни', 'Області', 'Райони', 'Населені пункти', 'Вулиці', 'Типи вулиць'])
                ->and(array_column($section['entries'], 'url'))->toBe([
                    '/admin/geo/countries', '/admin/geo/regions', '/admin/geo/districts',
                    '/admin/geo/settlements', '/admin/geo/streets', '/admin/geo/street-types',
                ])
                ->and(array_column($section['entries'], 'icon'))->toBe(['globe', 'map', 'layers', 'building-2', 'signpost', 'list-checks']);

            return $page;
        });
});

it('shows only the dictionaries the staff member may view', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions([GeoAbilities::for('settlements')['view']]));

    $this->get('/admin')
        ->assertInertia(function (Assert $page) {
            expect(array_column(geoMenuSection($page)['entries'], 'key'))->toBe(['geo-settlements']);

            return $page;
        });
});

it('keeps the menu valid together with the fixture pages and the long menu', function () {
    config(['fixtures.long_menu' => true]);

    app(MenuRegistry::class)->assertValid();
})->throwsNoExceptions();
