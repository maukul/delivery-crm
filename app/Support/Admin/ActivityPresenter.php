<?php

namespace App\Support\Admin;

use App\Models\Activity;
use App\Models\Contracts\Labelled;
use App\Models\User;
use App\Support\Translations\Translations;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The change log of a record as its page shows it: events newest first,
 * the author or the system, and each shown field before and after, in the
 * interface language.
 *
 * Translated values give the text of the interface language, lists are
 * joined with commas, and references name the record by its label, also
 * when it is in the trash.
 */
final class ActivityPresenter
{
    /**
     * @param  array<string, string>  $fields  shown fields and the translation keys of their labels, in display order
     * @param  array<string, class-string<Model&Labelled>>  $references  fields that hold the id of another record
     * @return list<array{id: int, event: string, at: string, author: string, changes: list<array{field: string, old: ?string, new: ?string}>}>
     */
    public static function for(Model $subject, array $fields, array $references = []): array
    {
        /** @var list<Activity> $entries */
        $entries = Activity::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->with('causer')
            ->orderByDesc('id')
            ->get()
            ->all();

        $cache = [];
        $referenceLabel = function (string $field, mixed $id) use ($references, &$cache): string {
            return $cache["{$field}:{$id}"] ??= self::recordLabel($references[$field], $id);
        };

        return array_map(fn (Activity $entry): array => [
            'id' => $entry->id,
            'event' => (string) $entry->event,
            'at' => $entry->created_at?->toIso8601String() ?? '',
            'author' => $entry->causer instanceof User ? $entry->causer->name : __('ui.history.system'),
            'changes' => self::changes($entry, $fields, $references, $referenceLabel),
        ], $entries);
    }

    /**
     * @param  array<string, string>  $fields
     * @param  array<string, class-string<Model&Labelled>>  $references
     * @param  Closure(string, mixed): string  $referenceLabel
     * @return list<array{field: string, old: ?string, new: ?string}>
     */
    private static function changes(Activity $entry, array $fields, array $references, Closure $referenceLabel): array
    {
        $old = $entry->attribute_changes?->get('old') ?? [];
        $new = $entry->attribute_changes?->get('attributes') ?? [];
        $changes = [];

        foreach ($fields as $field => $labelKey) {
            if (! array_key_exists($field, $new) && ! array_key_exists($field, $old)) {
                continue;
            }

            $reference = isset($references[$field]) ? fn (mixed $id): string => $referenceLabel($field, $id) : null;

            $changes[] = [
                'field' => __($labelKey),
                'old' => self::text($old[$field] ?? null, $reference),
                'new' => self::text($new[$field] ?? null, $reference),
            ];
        }

        return $changes;
    }

    /**
     * @param  (Closure(mixed): string)|null  $reference  names the record when the value is an id
     */
    private static function text(mixed $value, ?Closure $reference): ?string
    {
        return match (true) {
            $value === null, $value === [], $value === '' => null,
            $reference !== null => $reference($value),
            is_array($value) && array_is_list($value) => implode(', ', array_map(strval(...), $value)),
            is_array($value) => self::translated($value),
            is_bool($value) => __($value ? 'ui.common.yes' : 'ui.common.no'),
            default => (string) $value,
        };
    }

    /**
     * The text of the interface language, else uk, else the first one.
     *
     * @param  array<array-key, mixed>  $value
     */
    private static function translated(array $value): string
    {
        $text = $value[app()->getLocale()] ?? $value[Translations::FALLBACK_LOCALE] ?? reset($value);

        return (string) $text;
    }

    /**
     * @param  class-string<Model&Labelled>  $model
     */
    private static function recordLabel(string $model, mixed $id): string
    {
        // Without scopes, so a record in the trash keeps its name.
        $record = (new $model)->newQueryWithoutScopes()->find($id);

        return $record instanceof Labelled ? $record->label() : (string) $id;
    }
}
