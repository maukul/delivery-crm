<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;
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

    /**
     * The reason in the interface language, with the details filled in.
     */
    public function translatedMessage(): string
    {
        return match ($this->reason) {
            self::HAS_ACTIVE_CHILDREN => __('trash.denied.has_active_children', [
                'children' => self::countsList($this->details['counts']),
            ]),
            self::PARENT_TRASHED => __('trash.denied.parent_trashed', ['parent' => $this->details['title']]),
            self::UNIQUE_CONFLICT => $this->details['id'] === null
                ? __('trash.denied.unique_conflict_unknown', ['fields' => self::fieldList($this->details['fields'])])
                : __('trash.denied.unique_conflict', [
                    'fields' => self::fieldList($this->details['fields']),
                    'id' => $this->details['id'],
                ]),
            self::HAS_REFERENCES => __('trash.denied.has_references', [
                'references' => self::countsList($this->details['counts']),
            ]),
            default => $this->getMessage(),
        };
    }

    /**
     * Record types with their counts, named by `models.{table}` when that
     * translation exists.
     *
     * @param  array<string, int|null>  $counts
     */
    private static function countsList(array $counts): string
    {
        $items = [];

        foreach ($counts as $table => $count) {
            $type = Lang::has("models.{$table}") ? __("models.{$table}") : $table;
            $items[] = $count === null ? $type : __('trash.count', ['type' => $type, 'count' => $count]);
        }

        return implode(', ', $items);
    }

    /**
     * Field names, named by `validation.attributes.{field}` when that
     * translation exists.
     *
     * @param  list<string>  $fields
     */
    private static function fieldList(array $fields): string
    {
        $names = array_map(
            fn (string $field): string => Lang::has("validation.attributes.{$field}") ? __("validation.attributes.{$field}") : $field,
            $fields,
        );

        return implode(', ', $names);
    }
}
