<?php

use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

it('checks the permission of each page and form action', function (DictionaryCase $dictionary, string $permission) {
    $resource = $dictionary->resource;
    $form = $dictionary->form();
    $id = $dictionary->model::query()->create($form)->getKey();

    $calls = match ($permission) {
        'view' => [fn () => $this->get("/admin/{$resource}")],
        'create' => [fn () => $this->get("/admin/{$resource}/create"), fn () => $this->post("/admin/{$resource}", $form)],
        'update' => [fn () => $this->get("/admin/{$resource}/{$id}/edit"), fn () => $this->put("/admin/{$resource}/{$id}", $form)],
    };

    $this->app->instance(PermissionChecker::class, new FakePermissions(array_values(array_diff(
        ["{$resource}.view", "{$resource}.create", "{$resource}.update"],
        ["{$resource}.{$permission}"],
    ))));

    foreach ($calls as $call) {
        $call()->assertForbidden();
    }
})->with('dictionaries')->with(['view', 'create', 'update']);

it('lets the staff member with the permission in', function (DictionaryCase $dictionary, string $permission) {
    $resource = $dictionary->resource;
    $form = $dictionary->form();
    $id = $dictionary->model::query()->create($form)->getKey();
    $this->app->instance(PermissionChecker::class, new FakePermissions(["{$resource}.{$permission}"]));

    $responses = match ($permission) {
        'view' => [$this->get("/admin/{$resource}")],
        'create' => [$this->get("/admin/{$resource}/create")],
        'update' => [$this->get("/admin/{$resource}/{$id}/edit"), $this->put("/admin/{$resource}/{$id}", $form)],
    };

    foreach ($responses as $response) {
        expect($response->status())->not->toBe(403);
    }
})->with('dictionaries')->with(['view', 'create', 'update']);

it('names the trash permissions after the dictionary and shows the actions they allow', function (DictionaryCase $dictionary) {
    $resource = $dictionary->resource;

    expect($dictionary->model::trashAbilities($resource))->toBe([
        'delete' => "{$resource}.delete",
        'trash' => "{$resource}.trash",
        'restore' => "{$resource}.restore",
        'force-delete' => "{$resource}.force-delete",
    ]);

    $this->app->instance(PermissionChecker::class, new FakePermissions(["{$resource}.view", "{$resource}.delete", "{$resource}.trash", "{$resource}.restore"]));

    $this->get("/admin/{$resource}")
        ->assertInertia(fn (Assert $page) => $page->where('abilities', ['create' => false, 'update' => false, 'delete' => true, 'trash' => true]));

    $this->get("/admin/{$resource}/trash")
        ->assertInertia(fn (Assert $page) => $page->where('abilities', ['restore' => true, 'forceDelete' => false]));
})->with('dictionaries');
