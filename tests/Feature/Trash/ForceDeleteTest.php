<?php

it('removes a record in the trash for good', function (TrashEntity $entity) {
    $record = $entity->createTrashed();

    $response = $this->from($entity->url('trash'))
        ->delete($entity->url("trash/{$record->getKey()}"))
        ->assertRedirect($entity->url('trash'));

    assertToast($response, 'success', $record->trashTitle());

    expect($entity->find($record->getKey()))->toBeNull();
})->with('trash entities');

it('does not find an active record', function (TrashEntity $entity) {
    $record = $entity->create();

    $this->delete($entity->url("trash/{$record->getKey()}"))->assertNotFound();

    expect($entity->find($record->getKey())->trashed())->toBeFalse();
})->with('trash entities');

it('keeps a record that other records refer to', function (TrashEntity $entity) {
    $record = $entity->create();
    $entity->createDependent($record);
    $record->delete();

    $response = $this->from($entity->url('trash'))
        ->delete($entity->url("trash/{$record->getKey()}"))
        ->assertRedirect($entity->url('trash'));

    assertToast($response, 'error', "{$entity->dependentTable} — 1");

    expect($entity->find($record->getKey()))->not->toBeNull()
        ->and(DB::table($entity->dependentTable)->count())->toBe(1);
})->with('trash entities');
