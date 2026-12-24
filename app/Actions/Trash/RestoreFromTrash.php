<?php

namespace App\Actions\Trash;

use App\Exceptions\TrashActionDenied;
use App\Models\Contracts\HasTrash;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Returns a record from the trash to the active records.
 */
final class RestoreFromTrash
{
    /**
     * @param  class-string<Model&HasTrash>  $model
     *
     * @throws ModelNotFoundException when no record in the trash has the id
     * @throws TrashActionDenied
     */
    public function handle(string $model, int $id): Model&HasTrash
    {
        try {
            return DB::transaction(function () use ($model, $id): Model&HasTrash {
                $record = $model::queryInTrash()->lockForUpdate()->findOrFail($id);
                $record->restore();

                return $record;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            throw $this->conflict($model, $id, $exception);
        }
    }

    /**
     * The denial for a duplicate that the database caught after the model
     * check, for example one created by a concurrent request.
     *
     * @param  class-string<Model&HasTrash>  $model
     */
    private function conflict(string $model, int $id, UniqueConstraintViolationException $exception): TrashActionDenied
    {
        $record = $model::queryInTrash()->findOrFail($id);
        $query = $model::query()->whereKeyNot($id);

        foreach ($exception->columns as $column) {
            $query->where($column, $record->getAttributes()[$column] ?? null);
        }

        $existing = $exception->columns === [] ? null : $query->first();

        return new TrashActionDenied(TrashActionDenied::UNIQUE_CONFLICT, [
            'fields' => $exception->columns,
            'id' => $existing?->getKey(),
        ]);
    }
}
