<?php

namespace App\Support\Database;

use App\Models\Contracts\HasTrash;
use App\Models\Contracts\Selectable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Keeps records out of the trash until the transaction ends.
 *
 * A form checks that its record and the parents it names are active, but
 * another request may move them to the trash before the save. These locks
 * wait for such a request, check again, and hold off the next one: moving
 * to the trash locks the record `for update`. Saves of other records under
 * the same parent do not wait for each other.
 */
final class ActiveRecordLock
{
    /**
     * Lock the parents a form names; empty ones are skipped.
     *
     * @param  array<string, array{class-string<Model&HasTrash>, int|string|null}>  $parents  model and id by form field
     *
     * @throws ValidationException under the field of a parent that is in the trash or gone
     * @throws LogicException outside a transaction
     */
    public static function parents(array $parents): void
    {
        self::requireTransaction();

        foreach ($parents as $field => [$model, $id]) {
            if ($id !== null && $model::query()->whereKey($id)->lock('for key share')->value('id') === null) {
                throw ValidationException::withMessages([$field => __('validation.selectable')]);
            }
        }
    }

    /**
     * Lock the parents a form may name only while they can be selected, such
     * as active currencies; empty ones are skipped.
     *
     * The lock also holds off changes of the parent, not only its move to the
     * trash, so nobody makes it unselectable before the save.
     *
     * @param  array<string, array{class-string<Model&Selectable>, int|string|null}>  $parents  model and id by form field
     *
     * @throws ValidationException under the field of a parent that cannot be selected
     * @throws LogicException outside a transaction
     */
    public static function selectable(array $parents): void
    {
        self::requireTransaction();

        foreach ($parents as $field => [$model, $id]) {
            if ($id !== null && $model::selectableQuery()->whereKey($id)->lock('for share')->value('id') === null) {
                throw ValidationException::withMessages([$field => __('validation.selectable')]);
            }
        }
    }

    /**
     * Lock the record that is about to be saved and read it again, as another
     * request may have changed it meanwhile.
     *
     * @throws ModelNotFoundException when it is in the trash or gone, as its form would answer
     * @throws LogicException outside a transaction
     */
    public static function record(Model&HasTrash $record): void
    {
        self::requireTransaction();

        $record->newQuery()->lock('for no key update')->findOrFail($record->getKey(), [$record->getKeyName()]);
        $record->refresh();
    }

    private static function requireTransaction(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Record locks last until the transaction ends; open one first.');
        }
    }
}
