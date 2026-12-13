<?php

use Illuminate\Testing\TestResponse;

it('leaves a toast after each action that changes a record', function (DictionaryCase $dictionary) {
    $name = $dictionary->form()['name']['uk'];

    /**
     * Run the action in a fresh session, so the toast of an earlier action does not count.
     */
    $act = function (string $method, string $url, array $data = []): TestResponse {
        $this->flushSession();

        return $this->{$method}($url, $data);
    };

    assertToast($act('post', "/admin/{$dictionary->resource}", $dictionary->form()), 'success', "Запис «{$name}» збережено.");
    $id = $dictionary->soleId();

    assertToast($act('put', "/admin/{$dictionary->resource}/{$id}", $dictionary->form()), 'success', "Запис «{$name}» збережено.");
    assertToast($act('delete', "/admin/{$dictionary->resource}/{$id}"), 'success', 'переміщено в кошик');
    assertToast($act('patch', "/admin/{$dictionary->resource}/trash/{$id}/restore"), 'success', 'відновлено');

    $act('delete', "/admin/{$dictionary->resource}/{$id}");
    assertToast($act('delete', "/admin/{$dictionary->resource}/trash/{$id}"), 'success', 'видалено остаточно');
})->with('dictionaries');
