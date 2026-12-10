<?php

/**
 * Trash actions on a record whose state another window has already changed:
 * the method, the action address and the record as the other window left it.
 */
dataset('stale trash actions', [
    'restore a restored record' => ['PATCH', fn (TrashEntity $entity, int $id) => $entity->url("trash/{$id}/restore"), fn (TrashEntity $entity) => $entity->create()],
    'force-delete a restored record' => ['DELETE', fn (TrashEntity $entity, int $id) => $entity->url("trash/{$id}"), fn (TrashEntity $entity) => $entity->create()],
    'move a trashed record to the trash' => ['DELETE', fn (TrashEntity $entity, int $id) => $entity->url((string) $id), fn (TrashEntity $entity) => $entity->createTrashed()],
]);

it('goes back with a warning when the record changed in another window', function (TrashEntity $entity, string $method, Closure $path, Closure $create) {
    $record = $create($entity);
    $trash = $entity->url('trash').'?'.http_build_query(['search' => 'киї', 'page' => 2]);

    $response = $this->withHeaders(inertiaVisitHeaders())
        ->from($trash)
        ->{strtolower($method)}($path($entity, $record->getKey()));

    $response->assertRedirect($trash);
    assertToast($response, 'warning', 'Запис уже змінено в іншому вікні');
})->with('trash entities')->with('stale trash actions');

it('still answers not found to a request outside the admin client', function (TrashEntity $entity, string $method, Closure $path, Closure $create) {
    $record = $create($entity);

    $this->call($method, $path($entity, $record->getKey()))->assertNotFound();
})->with('trash entities')->with('stale trash actions');
