<?php

use App\Models\Activity;

it('logs creation, a change, moving to the trash, restoring and deleting for good', function (DictionaryCase $dictionary) {
    $this->post("/admin/{$dictionary->resource}", $dictionary->form());
    $id = $dictionary->soleId();

    $this->put("/admin/{$dictionary->resource}/{$id}", $dictionary->form(['name' => ['uk' => 'Нова назва']]));
    $this->delete("/admin/{$dictionary->resource}/{$id}");
    $this->patch("/admin/{$dictionary->resource}/trash/{$id}/restore");
    $this->delete("/admin/{$dictionary->resource}/{$id}");
    $this->delete("/admin/{$dictionary->resource}/trash/{$id}");

    $model = new ($dictionary->model);
    $activities = Activity::query()
        ->where('subject_type', $model->getMorphClass())
        ->where('subject_id', $id)
        ->orderBy('id')
        ->get();

    expect($activities->pluck('event')->unique()->values()->all())->toBe(['created', 'updated', 'deleted', 'restored', 'force-deleted'])
        ->and($activities->firstWhere('event', 'updated')->attribute_changes->get('attributes'))->toHaveKey('name');
})->with('dictionaries');
