<?php

use App\Support\Admin\Menu\MenuRegistry;
use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fixtures\Models\District;
use Tests\Support\Admin\FakePermissions;

it('passes only the trash actions the staff member may take', function (TrashEntity $entity) {
    $this->app->instance(PermissionChecker::class, new FakePermissions(["{$entity->resource}.trash", "{$entity->resource}.restore"]));
    $entity->createTrashed();

    $this->get($entity->url('trash'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('abilities', ['restore' => true, 'forceDelete' => false])
        );
})->with('trash entities');

it('passes the title, the list address and the action addresses of every row', function () {
    $record = regionTrashEntity()->createTrashed();

    $this->get('/admin/regions/trash')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Trash/Index')
            ->where('title', 'Кошик: Регіони')
            ->where('listUrl', route('admin.regions.index'))
            ->where('items.data.0.restoreUrl', route('admin.regions.trash.restore', $record->getKey()))
            ->where('items.data.0.forceDeleteUrl', route('admin.regions.trash.force-delete', $record->getKey()))
        );
});

it('names the trash in the interface language', function () {
    regionTrashEntity()->createTrashed();

    $this->withSession(['locale' => 'en'])
        ->get('/admin/regions/trash')
        ->assertInertia(fn (Assert $page) => $page->where('title', 'Trash: Regions'));
});

it('names the trash without a section when the menu has no list of it', function () {
    $this->app->extend(MenuRegistry::class, fn () => new MenuRegistry);
    regionTrashEntity()->createTrashed();

    $this->get('/admin/regions/trash')
        ->assertInertia(fn (Assert $page) => $page->where('title', 'Кошик'));
});

it('asks for permissions under the prefix the routes name', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions([
        'fixture.districts.trash',
        'fixture.districts.force-delete',
    ]));
    District::factory()->create()->delete();

    $this->get('/admin/districts/trash')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('resource', 'fixture.districts')
            ->where('abilities', ['restore' => false, 'forceDelete' => true])
        );

    $this->app->instance(PermissionChecker::class, new FakePermissions(['districts.trash']));

    $this->get('/admin/districts/trash')->assertForbidden();
});
