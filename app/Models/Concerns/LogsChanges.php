<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\ActivityLogStatus;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Change log shared by every entity: one entry per create, field change,
 * move to the trash, restore and force delete, with the author taken from
 * the authenticated user, or none for the system.
 *
 * Field changes keep the old and new values of fillable attributes. A
 * model lists attributes that must never reach the log, such as tokens,
 * in `protected array $secretAttributes`.
 *
 * The trash events are written explicitly, so a change that touches only
 * `deleted_at` is not dropped as empty and a force delete gives a single
 * entry. A soft delete leaves the model existing, a force delete does not,
 * so the `deleted` listener tells them apart without the deleting flag.
 *
 * The set of logged events is fixed by the trait, so the package's
 * `$recordEvents` and `$doNotRecordEvents` properties have no effect.
 *
 * @mixin Model
 */
trait LogsChanges
{
    use LogsActivity;

    public static function bootLogsChanges(): void
    {
        $usesTrash = in_array(SoftDeletes::class, class_uses_recursive(static::class), true);

        static::deleted(function (Model $model) use ($usesTrash): void {
            /** @var static $model */
            if ($usesTrash && ! $model->exists) {
                return;
            }

            $model->logLifecycleEvent('deleted');
        });

        if (! $usesTrash) {
            return;
        }

        static::registerModelEvent('restored', function (Model $model): void {
            /** @var static $model */
            $model->logLifecycleEvent('restored');
        });

        static::registerModelEvent('forceDeleted', function (Model $model): void {
            /** @var static $model */
            $model->logLifecycleEvent('force-deleted');
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->logExcept($this->logConfiguration('secretAttributes'))
            ->dontLogEmptyChanges();
    }

    /**
     * Events logged by the package listeners; the trash events are logged
     * by this trait.
     *
     * @return Collection<int, string>
     */
    protected static function eventsToBeRecorded(): Collection
    {
        return collect(['created', 'updated']);
    }

    protected function logLifecycleEvent(string $event): void
    {
        if (! $this->enableLoggingModelsEvents || app(ActivityLogStatus::class)->disabled()) {
            return;
        }

        activity($this->getActivitylogOptions()->logName)
            ->performedOn($this)
            ->event($event)
            ->log($event);
    }

    /**
     * @return list<string>
     */
    private function logConfiguration(string $property): array
    {
        return property_exists($this, $property) ? $this->{$property} : [];
    }
}
