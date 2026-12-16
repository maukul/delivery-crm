<?php

it('moves a record to the trash', function (TrashEntity $entity) {
    $record = $entity->create(['name' => ['uk' => 'Київ', 'en' => 'Kyiv']]);

    $response = $this->from($entity->url())
        ->delete($entity->url((string) $record->getKey()))
        ->assertRedirect($entity->url());

    assertToast($response, 'success', $record->trashTitle());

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

    $response = $this->from($entity->url())
        ->delete($entity->url((string) $record->getKey()))
        ->assertRedirect($entity->url());

    assertToast($response, 'error', $entity->childTable, '2');

    expect($entity->find($record->getKey())->trashed())->toBeFalse();
})->with('trash entities');

it('goes to the page the request names once the record is in the trash', function (TrashEntity $entity) {
    $record = $entity->create();

    $this->from($entity->url((string) $record->getKey()))
        ->delete($entity->url((string) $record->getKey()), ['redirect' => $entity->url()])
        ->assertRedirect($entity->url());
})->with('trash entities');

it('takes the full address of the page on this site', function () {
    $entity = regionTrashEntity();
    $record = $entity->create();

    $this->from($entity->url((string) $record->getKey()))
        ->delete($entity->url((string) $record->getKey()), ['redirect' => url($entity->url())])
        ->assertRedirect($entity->url());
});

it('goes back instead of to an address outside the site', function (string $redirect) {
    $entity = regionTrashEntity();
    $record = $entity->create();

    $this->from($entity->url())
        ->delete($entity->url((string) $record->getKey()), ['redirect' => $redirect])
        ->assertRedirect($entity->url());
})->with(['another site' => 'https://example.com/admin', 'another site starting with this host' => 'http://localhost.example.com/admin', 'protocol-relative' => '//example.com/admin', 'backslash' => '/\\example.com']);

it('stays on the page when the record cannot go to the trash', function (TrashEntity $entity) {
    $record = $entity->create();
    $entity->createChildren($record, 1);
    $page = $entity->url((string) $record->getKey());

    $this->from($page)
        ->delete($entity->url((string) $record->getKey()), ['redirect' => $entity->url()])
        ->assertRedirect($page);
})->with('trash entities');
