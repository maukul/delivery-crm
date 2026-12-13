<?php

use Inertia\Testing\AssertableInertia as Assert;

it('creates a record and shows it in the list, then saves new values', function (DictionaryCase $dictionary) {
    $this->post("/admin/{$dictionary->resource}", $dictionary->form())
        ->assertSessionHasNoErrors()
        ->assertRedirect("/admin/{$dictionary->resource}");

    $id = $dictionary->soleId();

    $this->get("/admin/{$dictionary->resource}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.data.0.id', $id)
            ->where('items.data.0.name', $dictionary->form()['name']['uk']));

    $this->put("/admin/{$dictionary->resource}/{$id}", $dictionary->form(['name' => ['uk' => 'Нова назва']]))
        ->assertSessionHasNoErrors()
        ->assertRedirect("/admin/{$dictionary->resource}");

    $this->get("/admin/{$dictionary->resource}")
        ->assertInertia(fn (Assert $page) => $page->where('items.data.0.name', 'Нова назва'));
})->with('dictionaries');
