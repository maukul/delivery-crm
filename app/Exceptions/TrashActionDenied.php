<?php

namespace App\Exceptions;

use App\Models\Contracts\Selectable;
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

    public const PROTECTED_RECORD = 'protected_record';

    public const PARENT_INACTIVE = 'parent_inactive';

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
     * A record the system needs, such as the base currency, cannot go to the trash.
     */
    public static function protectedRecord(Model $record): self
    {
        return new self(self::PROTECTED_RECORD, self::recordDetails($record));
    }

    /**
     * A record cannot be restored while a record it depends on is inactive.
     */
    public static function parentInactive(Model $parent): self
    {
        return new self(self::PARENT_INACTIVE, self::recordDetails($parent));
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
            self::PROTECTED_RECORD => __('trash.denied.protected_record', ['title' => $this->details['title']]),
            self::PARENT_INACTIVE => __('trash.denied.parent_inactive', ['parent' => $this->details['title']]),
            default => $this->getMessage(),
        };
    }

    /**
     * The type, id and name of a record: its option label when it has one,
     * otherwise its trash title.
     *
     * @return array{type: string, id: mixed, title: string}
     */
    private static function recordDetails(Model $record): array
    {
        $title = match (true) {
            $record instanceof Selectable => $record->optionLabel(),
            method_exists($record, 'trashTitle') => $record->trashTitle(),
            default => (string) $record->getKey(),
        };

        return ['type' => $record->getTable(), 'id' => $record->getKey(), 'title' => $title];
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
