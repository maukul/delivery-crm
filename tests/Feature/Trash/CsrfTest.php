<?php

it('rejects a restore without a csrf token', function (TrashEntity $entity) {
    enableCsrf();
    $record = $entity->createTrashed();

    $this->patch($entity->url("trash/{$record->getKey()}/restore"))->assertStatus(419);

    expect($entity->find($record->getKey())->trashed())->toBeTrue();
})->with('trash entities');

it('restores with a valid csrf token', function (TrashEntity $entity) {
    enableCsrf();
    $record = $entity->createTrashed();

    $this->withSession(['_token' => 'token'])
        ->patch($entity->url("trash/{$record->getKey()}/restore"), ['_token' => 'token'])
        ->assertRedirect();

    expect($entity->find($record->getKey())->trashed())->toBeFalse();
})->with('trash entities');
