<?php

use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Move records to the trash one minute apart, oldest first.
 *
 * @return list<int> Ids in the order they were deleted.
 */
function trashInSequence(TrashEntity $entity, int $count): array
{
    $ids = [];
    $start = Carbon::parse('2026-03-29 01:00:00', 'UTC');

    for ($i = 0; $i < $count; $i++) {
        $record = $entity->create();
        Carbon::setTestNow($start->copy()->addMinutes($i));
        $record->delete();
        $ids[] = $record->getKey();
    }

    Carbon::setTestNow();

    return $ids;
}

it('lists records in the trash with titles and deletion dates, newest first', function (TrashEntity $entity) {
    $ids = trashInSequence($entity, 20);
    $entity->create();

    $this->get($entity->url('trash'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Trash/Index', false)
            ->where('resource', $entity->resource)
            ->has('items.data', 20)
            ->where('items.data', fn ($items) => collect($items)->pluck('id')->all() === array_reverse($ids))
            ->has('items.data.0', fn (Assert $item) => $item
                ->where('id', $ids[19])
                ->where('title', $entity->find($ids[19])->trashTitle())
                ->where('deleted_at', '2026-03-29T04:19:00+03:00')
                ->etc()
            )
            ->where('items.next_page_url', null)
        );

    $this->get($entity->url('trash').'?page=2')
        ->assertRedirect($entity->url('trash').'?page=1');
})->with('trash entities');

it('breaks ties in deletion time by id', function (TrashEntity $entity) {
    Carbon::setTestNow('2026-03-29 01:00:00');
    $first = $entity->createTrashed();
    $second = $entity->createTrashed();
    Carbon::setTestNow();

    $this->get($entity->url('trash'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.data.0.id', $second->getKey())
            ->where('items.data.1.id', $first->getKey())
        );
})->with('trash entities');

it('splits the trash into pages of 25 records', function (TrashEntity $entity) {
    $ids = trashInSequence($entity, 26);

    $this->get($entity->url('trash'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 25)
            ->where('items.next_page_url', fn (?string $url) => $url !== null)
        );

    $this->get($entity->url('trash').'?page=2')
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.id', $ids[0])
        );
})->with('trash entities');

it('searches the trash by title in the interface language', function (TrashEntity $entity) {
    $kyiv = $entity->createTrashed(['name' => ['uk' => 'Київ', 'en' => 'Kyiv']]);
    $entity->createTrashed(['name' => ['uk' => 'Львів', 'en' => 'Lviv']]);
    $entity->create(['name' => ['uk' => 'Київщина', 'en' => 'Kyiv region']]);

    $this->get($entity->url('trash').'?'.http_build_query(['search' => 'киї']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('search', 'киї')
            ->has('items.data', 1)
            ->where('items.data.0.id', $kyiv->getKey())
            ->where('otherLocaleCounts', ['ru' => 0, 'en' => 0])
        );
})->with('trash entities');

it('counts trash matches in other languages', function (TrashEntity $entity) {
    $entity->createTrashed(['name' => ['uk' => 'Київ', 'en' => 'Kyiv']]);

    $this->withSession(['locale' => 'en'])
        ->get($entity->url('trash').'?'.http_build_query(['search' => 'киї']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 0)
            ->where('otherLocaleCounts', ['uk' => 1, 'ru' => 0])
        );
})->with('trash entities');

it('rejects a search longer than 255 characters', function (TrashEntity $entity) {
    $this->get($entity->url('trash').'?search='.str_repeat('a', 256))
        ->assertSessionHasErrors('search');
})->with('trash entities');
