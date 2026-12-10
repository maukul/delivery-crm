<?php

use Inertia\Testing\AssertableInertia as Assert;

it('redirects a page number past the last page to the last page', function (TrashEntity $entity) {
    foreach (range(1, 51) as $ignored) {
        $entity->createTrashed();
    }

    $this->get($entity->url('trash').'?'.http_build_query(['search' => 'ab', 'page' => 7]))
        ->assertRedirect($entity->url('trash').'?'.http_build_query(['search' => 'ab', 'page' => 3]));

    $this->get($entity->url('trash').'?page=3')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.current_page', 3)
            ->has('items.data', 1)
        );
})->with('trash entities');

it('redirects a page number that is not a positive number to the first page', function (string $number) {
    $entity = regionTrashEntity();

    foreach (range(1, 51) as $ignored) {
        $entity->createTrashed();
    }

    $this->get($entity->url('trash').'?'.http_build_query(['page' => $number, 'search' => 'abc']))
        ->assertRedirect($entity->url('trash').'?'.http_build_query(['search' => 'abc']));
})->with(['0', '-1', 'abc', '1.5']);

it('shows a page within range without a redirect', function (TrashEntity $entity) {
    foreach (range(1, 26) as $ignored) {
        $entity->createTrashed();
    }

    $this->get($entity->url('trash').'?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('items.current_page', 2));
})->with('trash entities');

it('shows one page with the total when the records fit on it', function (TrashEntity $entity) {
    foreach (range(1, 10) as $ignored) {
        $entity->createTrashed();
    }

    $this->get($entity->url('trash'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 10)
            ->where('items.last_page', 1)
            ->has('items.data', 10)
        );
})->with('trash entities');

it('redirects any page number of an empty trash to the first page', function (TrashEntity $entity) {
    $this->get($entity->url('trash').'?page=2')
        ->assertRedirect($entity->url('trash').'?page=1');
})->with('trash entities');
