<?php

use App\Support\Admin\Menu\InvalidMenu;
use App\Support\Admin\Menu\MenuGroup;
use App\Support\Admin\Menu\MenuGroupBuilder;
use App\Support\Admin\Menu\MenuItem;
use App\Support\Admin\Menu\MenuRegistry;
use App\Support\Admin\Menu\MenuSection;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fixtures\FixtureMenuServiceProvider;

/**
 * Icon names of the interface icon set.
 *
 * @return list<string>
 */
function interfaceIconNames(): array
{
    $source = file_get_contents(resource_path('js/components/ui/icons.ts'));

    preg_match('/export const icons = \{(.*?)\} as const;/s', (string) $source, $body);
    preg_match_all("/^\s*'?([a-z0-9-]+)'?:/m", $body[1], $names);

    return $names[1];
}

beforeEach(function () {
    adminTestRoutes(function () {
        Route::get('menu-a', fn () => 'a')->name('admin.menu-a');
        Route::get('menu-b', fn () => 'b')->name('admin.menu-b');
    });
    Route::getRoutes()->refreshNameLookups();
});

it('keeps sections, groups and items in the order they are declared', function () {
    $menu = new MenuRegistry;

    $menu->section('dictionaries', 'ui.menu.sections.main')
        ->item('a', 'ui.home.title', 'globe', 'admin.menu-a', 'a.view')
        ->group('statuses', 'ui.home.title', 'list-checks', fn (MenuGroupBuilder $group) => $group
            ->item('b', 'ui.home.title', 'map', 'admin.menu-b'));

    [$section] = $menu->sections();
    [$item, $group] = $section->entries;

    expect($section->key)->toBe('dictionaries')
        ->and($item)->toEqual(new MenuItem('a', 'ui.home.title', 'globe', 'admin.menu-a', 'a.view'))
        ->and($group)->toBeInstanceOf(MenuGroup::class)
        ->and($group->items)->toEqual([new MenuItem('b', 'ui.home.title', 'map', 'admin.menu-b')]);
});

it('adds entries to a section declared earlier', function () {
    $menu = new MenuRegistry;

    $menu->section('dictionaries', 'ui.menu.sections.main')->item('a', 'ui.home.title', 'globe', 'admin.menu-a');
    $menu->section('dictionaries', 'ui.menu.sections.main')->item('b', 'ui.home.title', 'map', 'admin.menu-b');

    expect($menu->sections())->toHaveCount(1)
        ->and(array_map(fn (MenuItem $item) => $item->key, $menu->items()))->toBe(['a', 'b']);
});

it('passes a valid menu', function () {
    $menu = new MenuRegistry;

    $menu->section('dictionaries', 'ui.menu.sections.main')
        ->item('a', 'ui.home.title', 'globe', 'admin.menu-a')
        ->group('statuses', 'ui.home.title', 'list-checks', fn (MenuGroupBuilder $group) => $group
            ->item('b', 'ui.home.title', 'map', 'admin.menu-b'));

    $menu->assertValid();
})->throwsNoExceptions();

it('names both entries that share an icon', function () {
    $menu = new MenuRegistry;

    $menu->section('dictionaries', 'ui.menu.sections.main')
        ->item('countries', 'ui.home.title', 'globe', 'admin.menu-a')
        ->group('statuses', 'ui.home.title', 'globe', fn (MenuGroupBuilder $group) => $group
            ->item('b', 'ui.home.title', 'map', 'admin.menu-b'));

    $menu->assertValid();
})->throws(InvalidMenu::class, 'Icon "globe" is used by "countries" and "statuses".');

it('rejects an entry with an unknown route', function () {
    $menu = new MenuRegistry;

    $menu->section('dictionaries', 'ui.menu.sections.main')
        ->item('a', 'ui.home.title', 'globe', 'admin.missing');

    $menu->assertValid();
})->throws(InvalidMenu::class, 'Item "a" links to the unknown route "admin.missing".');

it('rejects two items with the same address', function () {
    $menu = new MenuRegistry;

    $menu->section('dictionaries', 'ui.menu.sections.main')
        ->item('a', 'ui.home.title', 'globe', 'admin.menu-a')
        ->item('b', 'ui.home.title', 'map', 'admin.menu-a');

    $menu->assertValid();
})->throws(InvalidMenu::class, 'Items "a" and "b" link to the same address /admin/menu-a.');

it('rejects two entries with the same key', function () {
    $menu = new MenuRegistry;

    $menu->section('dictionaries', 'ui.menu.sections.main')
        ->item('a', 'ui.home.title', 'globe', 'admin.menu-a')
        ->item('a', 'ui.home.title', 'map', 'admin.menu-b');

    $menu->assertValid();
})->throws(InvalidMenu::class, 'Key "a" is used by more than one menu entry.');

it('puts home first in the main section whatever registers first', function () {
    $menu = app(MenuRegistry::class);

    $menu->section('main', 'ui.menu.sections.main')->item('a', 'ui.home.title', 'globe', 'admin.menu-a');

    [$main] = $menu->sections();

    expect($main->key)->toBe('main')
        ->and($main->entries[0])->toEqual(new MenuItem('home', 'ui.home.title', 'house', 'admin.home'));
});

it('keeps the product menu valid', function () {
    app(MenuRegistry::class)->assertValid();
})->throwsNoExceptions();

it('uses only icons of the interface icon set', function () {
    $menu = app(MenuRegistry::class);
    $icons = [];

    foreach ($menu->sections() as $section) {
        foreach ($section->entries as $entry) {
            $icons[] = $entry->icon;

            if ($entry instanceof MenuGroup) {
                array_push($icons, ...array_map(fn (MenuItem $item) => $item->icon, $entry->items));
            }
        }
    }

    expect($icons)->not->toBeEmpty()
        ->and(array_diff($icons, interfaceIconNames()))->toBe([]);
});

it('keeps the menu valid with the fixture pages and the long menu', function () {
    config(['fixtures.long_menu' => true]);

    $menu = app(MenuRegistry::class);

    $menu->assertValid();

    expect(array_map(fn (MenuSection $section) => $section->key, $menu->sections()))->toBe(['main', 'dictionaries', 'geo', 'long'])
        ->and($menu->sections()[3]->entries)->toHaveCount(FixtureMenuServiceProvider::LONG_MENU_SIZE)
        ->and(array_diff(array_map(fn (MenuItem $item) => $item->icon, $menu->items()), interfaceIconNames()))->toBe([]);
});

it('gives fixture menu entries a text in every interface language', function (string $locale) {
    config(['fixtures.long_menu' => true]);

    foreach (app(MenuRegistry::class)->items() as $item) {
        expect(__($item->label, locale: $locale))->not->toBe($item->label);
    }
})->with(['uk', 'ru', 'en']);

it('passes an item declared only in a service provider to the menu of its section', function () {
    $this->withSession(['locale' => 'en'])
        ->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('menu.1.key', 'dictionaries')
            ->where('menu.1.label', 'Dictionaries')
            ->where('menu.1.entries', fn ($entries) => collect($entries)->firstWhere('key', 'countries') == [
                'type' => 'item',
                'key' => 'countries',
                'label' => 'Test records',
                'icon' => 'landmark',
                'url' => '/admin/countries',
                'active' => false,
            ])
        );
});
