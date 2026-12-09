<?php

namespace App\Actions\Trash;

use App\Exceptions\TrashActionDenied;
use App\Models\Contracts\HasTrash;
use App\Support\Database\ReferenceInspector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Removes a record in the trash for good.
 */
final class ForceDeleteFromTrash
{
    /**
     * SQLSTATE of a foreign key violation in PostgreSQL.
     */
    private const FOREIGN_KEY_VIOLATION = '23503';

    public function __construct(private readonly ReferenceInspector $inspector) {}

    /**
     * @param  class-string<Model&HasTrash>  $model
     * @return Model&HasTrash the deleted record, which keeps its attributes
     *
     * @throws ModelNotFoundException when no record in the trash has the id
     * @throws TrashActionDenied
     */
    public function handle(string $model, int $id): Model&HasTrash
    {
        try {
            return DB::transaction(function () use ($model, $id): Model&HasTrash {
                $record = $model::queryInTrash()->lockForUpdate()->findOrFail($id);
                $record->forceDelete();

                return $record;
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() !== self::FOREIGN_KEY_VIOLATION) {
                throw $exception;
            }

            throw $this->referenced($model, $id, $exception);
        }
    }

    /**
     * The denial for a reference that only the database caught. When the
     * inspector cannot count it, the referring table has an unknown count.
     *
     * @param  class-string<Model&HasTrash>  $model
     */
    private function referenced(string $model, int $id, QueryException $exception): TrashActionDenied
    {
        $record = $model::queryInTrash()->findOrFail($id);
        $counts = $this->inspector->references($record);

        if ($counts === [] && preg_match('/referenced from table "([^"]+)"/', $exception->getMessage(), $match) === 1) {
            $counts = [$match[1] => null];
        }

        return TrashActionDenied::hasReferences($counts);
    }
}
