<?php

use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

it('changes nothing on a GET to a state-changing address', function (TrashEntity $entity, string $path) {
    $record = $entity->createTrashed();

    $this->get($entity->url(str_replace('{id}', (string) $record->getKey(), $path)))
        ->assertMethodNotAllowed();

    expect($entity->find($record->getKey())->trashed())->toBeTrue();
})->with('trash entities')->with([
    'restore' => 'trash/{id}/restore',
    'force delete' => 'trash/{id}',
]);

it('does not find a record that does not exist', function (TrashEntity $entity, string $method, string $path) {
    $this->call($method, $entity->url($path))->assertNotFound();
})->with('trash entities')->with([
    'delete' => ['DELETE', '999999'],
    'restore' => ['PATCH', 'trash/999999/restore'],
    'force delete' => ['DELETE', 'trash/999999'],
]);

it('accepts numeric ids only', function (TrashEntity $entity) {
    $this->delete($entity->url('abc'))->assertNotFound();
    $this->patch($entity->url('trash/abc/restore'))->assertNotFound();
})->with('trash entities');

it('opens the trash rather than a record page', function () {
    $this->get('/admin/countries/trash')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Trash/Index', false));
});

it('names the trash routes after the resource', function (TrashEntity $entity) {
    $record = $entity->createTrashed();
    $id = $record->getKey();

    expect(route("admin.{$entity->resource}.trash.index", absolute: false))->toBe($entity->url('trash'))
        ->and(route("admin.{$entity->resource}.trash.restore", $id, false))->toBe($entity->url("trash/{$id}/restore"))
        ->and(route("admin.{$entity->resource}.trash.force-delete", $id, false))->toBe($entity->url("trash/{$id}"))
        ->and(route("admin.{$entity->resource}.destroy", $id, false))->toBe($entity->url((string) $id));
})->with('trash entities');

it('forbids a trash action without its permission and changes nothing', function (TrashEntity $entity, string $method, string $path, string $ability, bool $trashed) {
    $record = $trashed ? $entity->createTrashed() : $entity->create();
    $granted = array_values(array_diff($entity->model::trashAbilities($entity->resource), [$entity->model::trashAbilities($entity->resource)[$ability]]));
    $this->app->instance(PermissionChecker::class, new FakePermissions($granted));

    $this->call($method, $entity->url(str_replace('{id}', (string) $record->getKey(), $path)))
        ->assertForbidden();

    expect($entity->find($record->getKey())?->trashed())->toBe($trashed);
})->with('trash entities')->with([
    'trash list' => ['GET', 'trash', 'trash', true],
    'move to trash' => ['DELETE', '{id}', 'delete', false],
    'restore' => ['PATCH', 'trash/{id}/restore', 'restore', true],
    'force delete' => ['DELETE', 'trash/{id}', 'force-delete', true],
]);
