<?php

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Region;

it('passes a success toast with the record name to the next page only', function (TrashEntity $entity, bool $inTrash, string $method, Closure $path, string $key) {
    $record = $inTrash ? $entity->createTrashed() : $entity->create();

    $this->from($entity->url('trash'))->call($method, $entity->url($path($record->getKey())));

    $this->get($entity->url('trash'))
        ->assertInertia(fn (Assert $page) => $page
            ->hasFlash('toasts', [['tone' => 'success', 'message' => __($key, ['title' => $record->trashTitle()])]])
        );

    $this->get($entity->url('trash'))
        ->assertInertia(fn (Assert $page) => $page->missingFlash('toasts'));
})->with('trash entities')->with([
    'moved' => [false, 'DELETE', fn (int $id) => (string) $id, 'trash.moved'],
    'restored' => [true, 'PATCH', fn (int $id) => "trash/{$id}/restore", 'trash.restored'],
    'deleted' => [true, 'DELETE', fn (int $id) => "trash/{$id}", 'trash.deleted'],
]);

it('passes the reason of a denied restore to the next page', function (TrashEntity $entity) {
    $record = $entity->createTrashed();
    $parent = $entity->parentOf($record);
    $parent->delete();

    $this->from($entity->url('trash'))->patch($entity->url("trash/{$record->getKey()}/restore"));

    $this->get($entity->url('trash'))
        ->assertInertia(fn (Assert $page) => $page->hasFlash('toasts', [[
            'tone' => 'error',
            'message' => __('trash.denied.parent_trashed', ['parent' => $parent->trashTitle()]),
        ]]));
})->with('trash entities with a parent');

it('names record types in the interface language', function () {
    app('translator')->addLines(['models.fixture_regions' => 'Регіони'], 'uk');
    $country = Country::factory()->create();
    Region::factory()->for($country)->count(2)->create();

    $this->from('/admin/countries/trash')->delete("/admin/countries/{$country->id}");

    $this->get('/admin/countries/trash')
        ->assertInertia(fn (Assert $page) => $page->hasFlash('toasts', [[
            'tone' => 'error',
            'message' => __('trash.denied.has_active_children', ['children' => 'Регіони — 2']),
        ]]));
});
