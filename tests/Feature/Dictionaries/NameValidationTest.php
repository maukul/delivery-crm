<?php

it('asks for the Ukrainian name of up to 255 characters', function (DictionaryCase $dictionary, mixed $name, bool $valid) {
    $response = $this->from("/admin/{$dictionary->resource}/create")
        ->post("/admin/{$dictionary->resource}", $dictionary->form(['name' => $name]));

    if ($valid) {
        $response->assertSessionHasNoErrors();
        expect($dictionary->model::query()->count())->toBe(1);
    } else {
        $response->assertSessionHasErrors('name.uk');
        expect($dictionary->model::query()->count())->toBe(0);
    }
})->with('dictionaries')->with([
    'empty' => [['uk' => ''], false],
    'spaces' => [['uk' => '   '], false],
    'other languages only' => [['en' => 'Name'], false],
    'Ukrainian only' => [['uk' => 'Назва'], true],
    '255 characters' => [['uk' => str_repeat('я', 255)], true],
    '256 characters' => [['uk' => str_repeat('я', 256)], false],
]);
