<?php

it('moves a record to the trash', function (TrashEntity $entity) {
    $record = $entity->create(['name' => ['uk' => 'Київ', 'en' => 'Kyiv']]);

    $this->from($entity->url())
        ->delete($entity->url((string) $record->getKey()))
        ->assertRedirect($entity->url())
        ->assertSessionHas('flash.type', 'success');

    $model = $entity->model;

    expect($model::query()->find($record->getKey()))->toBeNull()
        ->and($model::query()->whereTranslationContains('name', 'киї')->exists())->toBeFalse()
        ->and($entity->find($record->getKey())->trashed())->toBeTrue();
})->with('trash entities');

it('does not find a record that is already in the trash', function (TrashEntity $entity) {
    $record = $entity->createTrashed();
    $deletedAt = $entity->find($record->getKey())->deleted_at;

    $this->delete($entity->url((string) $record->getKey()))->assertNotFound();

    expect($entity->find($record->getKey())->deleted_at)->toEqual($deletedAt);
})->with('trash entities');

it('keeps a record with active children', function (TrashEntity $entity) {
    $record = $entity->create();
    $entity->createChildren($record, 2);

    $this->from($entity->url())
        ->delete($entity->url((string) $record->getKey()))
        ->assertRedirect($entity->url())
        ->assertSessionHas('flash', fn (array $flash) => $flash['type'] === 'error'
            && str_contains($flash['message'], $entity->childTable)
            && str_contains($flash['message'], '2'));

    expect($entity->find($record->getKey())->trashed())->toBeFalse();
})->with('trash entities');
