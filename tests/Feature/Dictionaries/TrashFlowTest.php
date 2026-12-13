<?php

use Inertia\Testing\AssertableInertia as Assert;

/**
 * Ids of the records in the list and in the trash of the dictionary.
 *
 * @return array{list: list<int>, trash: list<int>}
 */
function dictionaryPlaces(DictionaryCase $dictionary): array
{
    $ids = fn (string $url): array => array_column(test()->get($url)->viewData('page')['props']['items']['data'], 'id');

    return [
        'list' => $ids("/admin/{$dictionary->resource}"),
        'trash' => $ids("/admin/{$dictionary->resource}/trash"),
    ];
}

it('moves a record to the trash, restores it, moves it again and deletes it for good', function (DictionaryCase $dictionary) {
    $this->post("/admin/{$dictionary->resource}", $dictionary->form())->assertSessionHasNoErrors();
    $id = $dictionary->soleId();

    expect(dictionaryPlaces($dictionary))->toBe(['list' => [$id], 'trash' => []]);

    $this->delete("/admin/{$dictionary->resource}/{$id}")->assertSessionHasNoErrors();
    expect(dictionaryPlaces($dictionary))->toBe(['list' => [], 'trash' => [$id]]);

    $this->patch("/admin/{$dictionary->resource}/trash/{$id}/restore");
    expect(dictionaryPlaces($dictionary))->toBe(['list' => [$id], 'trash' => []]);

    $this->delete("/admin/{$dictionary->resource}/{$id}");
    $this->delete("/admin/{$dictionary->resource}/trash/{$id}");
    expect(dictionaryPlaces($dictionary))->toBe(['list' => [], 'trash' => []])
        ->and($dictionary->model::query()->withTrashed()->count())->toBe(0);

    $this->get("/admin/{$dictionary->resource}/trash")
        ->assertInertia(fn (Assert $page) => $page->where('listUrl', route("admin.{$dictionary->resource}.index")));
})->with('dictionaries');
