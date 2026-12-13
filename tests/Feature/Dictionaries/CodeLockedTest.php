<?php

it('keeps the code of a saved record', function (string $model, string $resource, string $code, string $otherCode) {
    $record = $model::factory()->create(['code' => $code]);

    $this->from("/admin/{$resource}/{$record->id}/edit")
        ->put("/admin/{$resource}/{$record->id}", ['name' => ['uk' => 'Назва'], 'code' => $otherCode])
        ->assertSessionHasErrors(['code' => 'Код не можна змінити після створення.']);

    expect($record->refresh()->code)->toBe($code)
        ->and(fn () => $record->update(['code' => $otherCode]))->toThrow(LogicException::class);
})->with('dictionaries with a code');
