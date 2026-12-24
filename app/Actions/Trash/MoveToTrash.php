<?php

namespace App\Actions\Trash;

use App\Exceptions\TrashActionDenied;
use App\Models\Contracts\HasTrash;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Moves an active record to the trash.
 */
final class MoveToTrash
{
    /**
     * @param  class-string<Model&HasTrash>  $model
     *
     * @throws ModelNotFoundException when no active record has the id
     * @throws TrashActionDenied
     */
    public function handle(string $model, int $id): Model&HasTrash
    {
        return DB::transaction(function () use ($model, $id): Model&HasTrash {
            $record = $model::query()->lockForUpdate()->findOrFail($id);
            $record->delete();

            return $record;
        }, attempts: 3);
    }
}
