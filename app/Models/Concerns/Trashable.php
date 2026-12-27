<?php

namespace App\Models\Concerns;

use App\Exceptions\TrashActionDenied;
use App\Models\Contracts\HasTrash;
use App\Support\Database\ReferenceInspector;
use App\Support\Translations\Translations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Trash behavior shared by every entity: soft delete, restore and force
 * delete guarded by the rules for related data.
 *
 * A model configures it with properties:
 * - `protected array $trashChildren` — HasMany relations whose active
 *   records block moving the model to the trash;
 * - `protected array $trashParents` — BelongsTo relations whose trashed
 *   record blocks restoring the model;
 * - `protected array $uniqueWhileActive` — columns, or lists of columns
 *   for composite keys, that must stay unique among active records;
 * - `protected array $trashParts` — HasMany relations to records that are
 *   part of the model, such as its alternative names: they go to the trash
 *   and back with it, do not count as references and are deleted with it
 *   for good;
 * - `protected array $trashUniqueChecks` — names of model methods for
 *   uniqueness a column list cannot express, such as a name compared
 *   without case: each returns `['fields' => [...], 'record' => $active]`
 *   for an active duplicate, or null, and a duplicate blocks restoring;
 * - `protected string $trashTitleUsing` — name of a model method that gives
 *   the title shown in the trash instead of the `name` attribute;
 * - `protected array $trashTitleParents` — BelongsTo relations that title
 *   reads, loaded for the whole page of the trash, trashed ones included;
 * - `protected string $trashSearchUsing` — name of a model method that
 *   brings a search term to the form in which names are stored.
 *
 * Rules of its own go into `extraMoveToTrashGuards()` and
 * `extraRestoreGuards()`; a model overrides these hooks, not the guards,
 * because a method of the model hides the trait method it would call.
 *
 * The guards run in model events, so direct calls cannot bypass them. A
 * model using the trait implements HasTrash.
 *
 * @see HasTrash
 *
 * @mixin Model
 */
trait Trashable
{
    use SoftDeletes;

    public static function bootTrashable(): void
    {
        static::deleting(function (Model $model): void {
            /** @var static $model */
            if (! $model->isForceDeleting()) {
                $model->guardMoveToTrash();

                return;
            }

            $model->guardForceDelete();
            $model->deleteTrashParts();
        });

        static::restoring(function (Model $model): void {
            /** @var static $model */
            $model->guardRestore();
        });
    }

    /**
     * Records in the trash.
     *
     * @return Builder<static>
     */
    public static function queryInTrash(): Builder
    {
        return static::query()->onlyTrashed();
    }

    /**
     * Records in the trash with the parents their titles read.
     *
     * @return Builder<static>
     */
    public static function queryTrashList(): Builder
    {
        $model = static::query()->getModel();
        $parents = property_exists($model, 'trashTitleParents') ? $model->trashTitleParents : [];

        return static::queryInTrash()->with(array_fill_keys(
            $parents,
            fn (Relation $parent) => $parent->withoutGlobalScope(SoftDeletingScope::class),
        ));
    }

    /**
     * The search term of the trash in the form in which names are stored.
     */
    public static function trashSearchTerm(string $term): string
    {
        $model = static::query()->getModel();

        return property_exists($model, 'trashSearchUsing') ? $model->{$model->trashSearchUsing}($term) : $term;
    }

    /**
     * Ability names of the trash actions for a resource.
     *
     * @return array{delete: string, trash: string, restore: string, force-delete: string}
     */
    public static function trashAbilities(string $resource): array
    {
        return [
            'delete' => "{$resource}.delete",
            'trash' => "{$resource}.trash",
            'restore' => "{$resource}.restore",
            'force-delete' => "{$resource}.force-delete",
        ];
    }

    /**
     * The name shown in the trash: what the `trashTitleUsing` method
     * returns, otherwise the `name` attribute in the interface locale.
     */
    public function trashTitle(): string
    {
        if (property_exists($this, 'trashTitleUsing')) {
            return (string) $this->{$this->trashTitleUsing}();
        }

        $name = $this->getAttribute('name');

        return $name instanceof Translations ? $name->get() : (string) $name;
    }

    /**
     * References without foreign keys, such as polymorphic links, per type.
     *
     * @return array<string, int>
     */
    protected function extraReferences(): array
    {
        return [];
    }

    /**
     * Rules of the model itself that block moving it to the trash; they run
     * after the shared checks.
     *
     * @throws TrashActionDenied
     */
    protected function extraMoveToTrashGuards(): void {}

    /**
     * Rules of the model itself that block restoring it; they run after the
     * shared checks.
     *
     * @throws TrashActionDenied
     */
    protected function extraRestoreGuards(): void {}

    /**
     * @throws TrashActionDenied
     */
    protected function guardMoveToTrash(): void
    {
        $counts = [];

        foreach ($this->trashConfiguration('trashChildren') as $name) {
            /** @var HasMany<Model, $this> $relation */
            $relation = $this->{$name}();
            $count = $relation->count();

            if ($count > 0) {
                $counts[$relation->getRelated()->getTable()] = $count;
            }
        }

        if ($counts !== []) {
            throw TrashActionDenied::hasActiveChildren($counts);
        }

        $this->extraMoveToTrashGuards();
    }

    /**
     * @throws TrashActionDenied
     */
    protected function guardRestore(): void
    {
        foreach ($this->trashConfiguration('trashParents') as $name) {
            /** @var BelongsTo<Model, $this> $relation */
            $relation = $this->{$name}();
            // Locked, so the parent does not go to the trash before this record returns.
            $parent = $relation->withoutGlobalScope(SoftDeletingScope::class)->lock('for key share')->first();

            if ($parent !== null && method_exists($parent, 'trashed') && $parent->trashed()) {
                $title = method_exists($parent, 'trashTitle') ? $parent->trashTitle() : (string) $parent->getKey();

                throw TrashActionDenied::parentTrashed($parent, $title);
            }
        }

        foreach ($this->trashConfiguration('uniqueWhileActive') as $columns) {
            $columns = (array) $columns;
            $existing = $this->activeDuplicate($columns);

            if ($existing !== null) {
                throw TrashActionDenied::uniqueConflict($columns, $existing);
            }
        }

        foreach ($this->trashConfiguration('trashUniqueChecks') as $check) {
            /** @var array{fields: list<string>, record: Model}|null $duplicate */
            $duplicate = $this->{$check}();

            if ($duplicate !== null) {
                throw TrashActionDenied::uniqueConflict($duplicate['fields'], $duplicate['record']);
            }
        }

        $this->extraRestoreGuards();
    }

    /**
     * @throws TrashActionDenied
     */
    protected function guardForceDelete(): void
    {
        $counts = array_diff_key(app(ReferenceInspector::class)->references($this), array_flip($this->trashPartTables()));

        foreach ($this->extraReferences() as $type => $count) {
            if ($count > 0) {
                $counts[$type] = ($counts[$type] ?? 0) + $count;
            }
        }

        if ($counts !== []) {
            throw TrashActionDenied::hasReferences($counts);
        }
    }

    /**
     * Delete the parts of the model before the model itself. ForceDeleteFromTrash
     * runs this in its transaction; a bare forceDelete() should run in one too,
     * or a failed delete of the model leaves it without its parts.
     */
    protected function deleteTrashParts(): void
    {
        foreach ($this->trashConfiguration('trashParts') as $name) {
            /** @var HasMany<Model, $this> $relation */
            $relation = $this->{$name}();
            $relation->delete();
        }
    }

    /**
     * Tables of the parts of the model.
     *
     * @return list<string>
     */
    private function trashPartTables(): array
    {
        return array_map(function (string $name): string {
            /** @var HasMany<Model, $this> $relation */
            $relation = $this->{$name}();

            return $relation->getRelated()->getTable();
        }, $this->trashConfiguration('trashParts'));
    }

    /**
     * Another active record with the same values in the columns; a null
     * value never conflicts, as in a database unique index.
     *
     * @param  list<string>  $columns
     */
    private function activeDuplicate(array $columns): ?Model
    {
        $query = $this->newQuery()->whereKeyNot($this->getKey());

        foreach ($columns as $column) {
            $value = $this->getAttributes()[$column] ?? null;

            if ($value === null) {
                return null;
            }

            $query->where($column, $value);
        }

        return $query->first();
    }

    /**
     * @return list<string|list<string>>
     */
    private function trashConfiguration(string $property): array
    {
        return property_exists($this, $property) ? $this->{$property} : [];
    }
}
