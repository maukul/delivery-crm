<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * A trash action broke the rules for related data and changed nothing.
 */
final class TrashActionDenied extends RuntimeException
{
    public const HAS_ACTIVE_CHILDREN = 'has_active_children';

    public const PARENT_TRASHED = 'parent_trashed';

    public const UNIQUE_CONFLICT = 'unique_conflict';

    public const HAS_REFERENCES = 'has_references';

    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(public readonly string $reason, public readonly array $details = [])
    {
        parent::__construct("Trash action denied: {$reason}.");
    }

    /**
     * @param  array<string, int>  $counts  Active children per table.
     */
    public static function hasActiveChildren(array $counts): self
    {
        return new self(self::HAS_ACTIVE_CHILDREN, ['counts' => $counts]);
    }

    public static function parentTrashed(Model $parent, string $title): self
    {
        return new self(self::PARENT_TRASHED, [
            'type' => $parent->getTable(),
            'id' => $parent->getKey(),
            'title' => $title,
        ]);
    }

    /**
     * @param  list<string>  $fields
     */
    public static function uniqueConflict(array $fields, Model $existing): self
    {
        return new self(self::UNIQUE_CONFLICT, ['fields' => $fields, 'id' => $existing->getKey()]);
    }

    /**
     * @param  array<string, int|null>  $counts  Referring records per table;
     *                                           null when only the database knows.
     */
    public static function hasReferences(array $counts): self
    {
        return new self(self::HAS_REFERENCES, ['counts' => $counts]);
    }
}
