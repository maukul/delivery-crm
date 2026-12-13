<?php

use App\Support\Admin\Menu\MenuRegistry;
use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

/**
 * The delivery dictionaries among the entries of the «Dictionaries» section.
 *
 * @param  list<array<string, mixed>>  $entries
 * @return list<array<string, mixed>>
 */
function deliveryDictionaryEntries(iterable $entries): array
{
    return collect($entries)
        ->whereIn('key', ['services', 'delivery-types', 'cargo-types', 'currencies'])
        ->values()
        ->all();
}

it('lists the delivery dictionaries in their order with their own icons', function () {
    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('menu.1.key', 'dictionaries')
            ->where('menu.1.label', 'Довідники')
            ->where('menu.1.entries', function ($entries) {
                $items = deliveryDictionaryEntries($entries);

                expect(array_column($items, 'key'))->toBe(['services', 'delivery-types', 'cargo-types', 'currencies'])
                    ->and(array_column($items, 'label'))->toBe(['Послуги', 'Типи доставки', 'Типи вантажу', 'Валюти'])
                    ->and(array_column($items, 'url'))->toBe(['/admin/services', '/admin/delivery-types', '/admin/cargo-types', '/admin/currencies'])
                    ->and(array_unique(array_column($items, 'icon')))->toHaveCount(4);

                return true;
            }));

    app(MenuRegistry::class)->assertValid();
});

it('hides a dictionary the staff member may not view', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions(['services.view', 'delivery-types.view', 'currencies.view']));

    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('menu.1.entries', fn ($entries) => array_column(deliveryDictionaryEntries($entries), 'key') === ['services', 'delivery-types', 'currencies']));
});
