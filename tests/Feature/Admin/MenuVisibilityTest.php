<?php

use App\Support\Admin\Menu\MenuGroupBuilder;
use App\Support\Admin\Menu\MenuRegistry;
use App\Support\Admin\Menu\MenuResolver;
use App\Support\Admin\PermissionChecker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\Support\Admin\FakePermissions;

beforeEach(function () {
    adminTestRoutes(function () {
        foreach (['item-a', 'item-b', 'item-c', 'item-d'] as $name) {
            Route::get($name, fn () => $name)->name("admin.{$name}");
        }
    });
    Route::getRoutes()->refreshNameLookups();

    $this->menu = new MenuRegistry;
    $this->menu->section('dictionaries', 'ui.menu.sections.main')
        ->item('a', 'ui.home.title', 'globe', 'admin.item-a', 'a')
        ->item('b', 'ui.home.title', 'map', 'admin.item-b', 'b');
    $this->menu->section('settings', 'ui.menu.sections.main')
        ->item('free', 'ui.home.title', 'settings', 'admin.item-c')
        ->group('statuses', 'ui.home.title', 'list-checks', fn (MenuGroupBuilder $group) => $group
            ->item('d', 'ui.home.title', 'tag', 'admin.item-d', 'd'));
});

/**
 * Keys of the visible sections and of their entries.
 *
 * @param  list<string>  $permissions
 * @return array<string, list<string>>
 */
function visibleMenu(MenuRegistry $menu, array $permissions): array
{
    $resolved = (new MenuResolver($menu))->resolve(Request::create('/admin'), new FakePermissions($permissions));

    $visible = [];

    foreach ($resolved->sections as $section) {
        $visible[$section['key']] = array_map(fn (array $entry) => $entry['key'], $section['entries']);
    }

    return $visible;
}

it('shows only the items the staff member may open', function () {
    expect(visibleMenu($this->menu, ['a']))->toBe([
        'dictionaries' => ['a'],
        'settings' => ['free'],
    ]);
});

it('hides a section without visible items', function () {
    expect(visibleMenu($this->menu, []))->not->toHaveKey('dictionaries');
});

it('hides a group whose items are all hidden', function () {
    expect(visibleMenu($this->menu, []))->toBe(['settings' => ['free']])
        ->and(visibleMenu($this->menu, ['d']))->toBe(['settings' => ['free', 'statuses']]);
});

it('shows every item until roles exist', function () {
    $resolved = app(MenuResolver::class)->resolve(Request::create('/admin'), app(PermissionChecker::class));

    expect(array_column($resolved->sections, 'key'))->toBe(['main', 'dictionaries', 'geo']);
});
