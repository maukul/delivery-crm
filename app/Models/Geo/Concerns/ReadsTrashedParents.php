<?php

namespace App\Models\Geo\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Reads a parent for a label even when the parent is in the trash, so a
 * saved value keeps its full label. A list avoids a query per row by eager
 * loading the relation with withTrashed(). A parent read here stays
 * cached as the relation, so `$settlement->region` then returns it even
 * from the trash.
 *
 * @mixin Model
 */
trait ReadsTrashedParents
{
    protected function parentWithTrashed(string $relation): ?Model
    {
        if ($this->relationLoaded($relation) && $this->getRelation($relation) !== null) {
            return $this->getRelation($relation);
        }

        /** @var BelongsTo<Model, $this> $belongsTo */
        $belongsTo = $this->{$relation}();

        if ($this->getAttribute($belongsTo->getForeignKeyName()) === null) {
            return null;
        }

        /** @var Model|null $parent */
        $parent = $belongsTo->withoutGlobalScope(SoftDeletingScope::class)->first();
        $this->setRelation($relation, $parent);

        return $parent;
    }
}
