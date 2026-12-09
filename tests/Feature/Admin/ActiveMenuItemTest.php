<?php

use App\Support\Admin\GrantAllPermissions;
use App\Support\Admin\Menu\MenuGroupBuilder;
use App\Support\Admin\Menu\MenuRegistry;
use App\Support\Admin\Menu\MenuResolver;
use App\Support\Admin\Menu\ResolvedMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    adminTestRoutes(function () {
        Route::get('awb-statuses', fn () => '')->name('admin.awb-statuses.index');
        Route::get('awb-statuses-categories', fn () => '')->name('admin.awb-statuses-categories.index');
        Route::get('settings', fn () => '')->name('admin.settings.index');
        Route::get('settings/zones', fn () => '')->name('admin.zones.index');
    });
    Route::getRoutes()->refreshNameLookups();

    $this->menu = new MenuRegistry;
    $this->menu->section('main', 'ui.menu.sections.main')
        ->item('home', 'ui.home.title', 'house', 'admin.home');
    $this->menu->section('dictionaries', 'fixtures.menu.sections.dictionaries')
        ->item('awb-statuses', 'fixtures.menu.countries', 'list-checks', 'admin.awb-statuses.index')
        ->item('awb-statuses-categories', 'fixtures.menu.regions', 'tags', 'admin.awb-statuses-categories.index')
        ->group('settings-group', 'fixtures.menu.sections.long', 'settings', fn (MenuGroupBuilder $group) => $group
            ->item('settings', 'fixtures.menu.long_1', 'map', 'admin.settings.index')
            ->item('zones', 'fixtures.menu.long_2', 'map-pin', 'admin.zones.index'));
});

function resolveMenuAt(MenuRegistry $menu, string $path): ResolvedMenu
{
    return (new MenuResolver($menu))->resolve(Request::create($path), new GrantAllPermissions);
}

/**
 * Keys of the active items and groups.
 *
 * @return list<string>
 */
function activeEntries(ResolvedMenu $menu): array
{
    $active = [];

    foreach ($menu->sections as $section) {
        foreach ($section['entries'] as $entry) {
            if ($entry['active']) {
                $active[] = $entry['key'];
            }

            foreach ($entry['items'] ?? [] as $item) {
                if ($item['active']) {
                    $active[] = $item['key'];
                }
            }
        }
    }

    return $active;
}

it('marks the item of the current address', function (string $path, array $active) {
    expect(activeEntries(resolveMenuAt($this->menu, $path)))->toBe($active);
})->with([
    'home' => ['/admin', ['home']],
    'list' => ['/admin/awb-statuses', ['awb-statuses']],
    'edit form' => ['/admin/awb-statuses/5/edit', ['awb-statuses']],
    'trash' => ['/admin/awb-statuses/trash', ['awb-statuses']],
    'address with a longer last segment' => ['/admin/awb-statuses-categories', ['awb-statuses-categories']],
    'unknown page' => ['/admin/unknown-page', []],
    'nested item wins over its parent address' => ['/admin/settings/zones/3/edit', ['settings-group', 'zones']],
    'parent address' => ['/admin/settings', ['settings-group', 'settings']],
]);

it('keeps home first', function () {
    $sections = resolveMenuAt($this->menu, '/admin/awb-statuses')->sections;

    expect($sections[0]['entries'][0]['key'])->toBe('home');
});

it('expands only the group with the active item', function () {
    $group = resolveMenuAt($this->menu, '/admin/settings/zones/3/edit')->sections[1]['entries'][2];

    expect($group)->toMatchArray(['type' => 'group', 'active' => true, 'expanded' => true]);

    $group = resolveMenuAt($this->menu, '/admin/awb-statuses')->sections[1]['entries'][2];

    expect($group)->toMatchArray(['active' => false, 'expanded' => false]);
});

it('passes items with a translated label, an icon and an address', function () {
    app()->setLocale('en');

    $item = resolveMenuAt($this->menu, '/admin')->sections[1]['entries'][0];

    expect($item)->toBe([
        'type' => 'item',
        'key' => 'awb-statuses',
        'label' => 'Test records',
        'icon' => 'list-checks',
        'url' => '/admin/awb-statuses',
        'active' => false,
    ]);
});

it('builds the breadcrumbs from home, the section and the active item', function () {
    app()->setLocale('en');

    expect(resolveMenuAt($this->menu, '/admin/settings/zones/3/edit')->breadcrumbs)->toBe([
        ['label' => 'Home', 'url' => '/admin'],
        ['label' => 'Dictionaries', 'url' => null],
        ['label' => 'Item 2', 'url' => '/admin/settings/zones'],
    ]);
});

it('starts the breadcrumbs from home on a page outside the menu', function () {
    app()->setLocale('en');

    expect(resolveMenuAt($this->menu, '/admin/unknown-page')->breadcrumbs)->toBe([
        ['label' => 'Home', 'url' => '/admin'],
    ]);
});

it('has no breadcrumbs on home', function () {
    expect(resolveMenuAt($this->menu, '/admin')->breadcrumbs)->toBe([]);
});
