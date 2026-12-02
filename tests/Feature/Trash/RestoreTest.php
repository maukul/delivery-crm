<?php

use Illuminate\Support\Arr;

it('restores a record with all its values', function (TrashEntity $entity) {
    $record = $entity->create();
    $before = Arr::except($entity->find($record->getKey())->getAttributes(), ['updated_at', 'deleted_at']);
    $record->delete();

    $this->from($entity->url('trash'))
        ->patch($entity->url("trash/{$record->getKey()}/restore"))
        ->assertRedirect($entity->url('trash'))
        ->assertSessionHas('flash.type', 'success');

    $restored = $entity->model::query()->find($record->getKey());

    expect($restored)->not->toBeNull()
        ->and(Arr::except($restored->getAttributes(), ['updated_at', 'deleted_at']))->toEqual($before);
})->with('trash entities');

it('does not find an active record', function (TrashEntity $entity) {
    $record = $entity->create();

    $this->patch($entity->url("trash/{$record->getKey()}/restore"))->assertNotFound();
})->with('trash entities');

it('keeps a record in the trash while its parent is there', function (TrashEntity $entity) {
    $record = $entity->createTrashed();
    $parent = $entity->parentOf($record);
    $parent->delete();

    $this->from($entity->url('trash'))
        ->patch($entity->url("trash/{$record->getKey()}/restore"))
        ->assertRedirect($entity->url('trash'))
        ->assertSessionHas('flash', fn (array $flash) => $flash['type'] === 'error'
            && str_contains($flash['message'], $parent->trashTitle()));

    expect($entity->find($record->getKey())->trashed())->toBeTrue();
})->with('trash entities with a parent');

it('keeps a record in the trash when an active record has the same unique value', function (TrashEntity $entity) {
    $record = $entity->createTrashed();
    $active = $entity->createDuplicate($record);

    $this->from($entity->url('trash'))
        ->patch($entity->url("trash/{$record->getKey()}/restore"))
        ->assertSessionHas('flash', fn (array $flash) => $flash['type'] === 'error'
            && str_contains($flash['message'], 'код')
            && str_contains($flash['message'], "#{$active->getKey()}"));

    expect($entity->find($record->getKey())->trashed())->toBeTrue();
})->with('trash entities');
