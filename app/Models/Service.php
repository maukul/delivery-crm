<?php

namespace App\Models;

use App\Enums\ServiceScope;
use App\Exceptions\TrashActionDenied;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Models\Contracts\Selectable;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
use App\Support\Translations\Translations;
use App\Support\Translations\TranslationSearch;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * A delivery service with its scope, the currency of its prices, the
 * factor for volumetric weight and its place in lists.
 *
 * @property int $id
 * @property string $code
 * @property Translations $name
 * @property ServiceScope $scope
 * @property int $currency_id
 * @property string $volumetric_factor
 * @property bool $show_in_widget
 * @property int $position
 * @property-read Currency $currency
 */
#[Table('services')]
#[Fillable(['code', 'name', 'scope', 'currency_id', 'volumetric_factor', 'show_in_widget', 'position'])]
#[UseFactory(ServiceFactory::class)]
class Service extends Model implements HasTrash, Selectable
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory, LogsChanges, Translatable, Trashable, UsesTimestampTz;

    /**
     * The code of the delivery within one city.
     */
    public const string CODE_INTRA_CITY = 'express-city';

    /**
     * The highest position a service can have.
     */
    public const int MAX_POSITION = 9999;

    /**
     * The step between positions of new services.
     */
    public const int POSITION_STEP = 10;

    /**
     * The volumetric factor a new service starts with, in kilograms per cubic metre.
     */
    public const int DEFAULT_VOLUMETRIC_FACTOR = 250;

    /**
     * @var list<string>
     */
    protected array $uniqueWhileActive = ['code'];

    /**
     * @var list<string>
     */
    protected array $trashParents = ['currency'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'show_in_widget' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => AsTranslations::class,
            'scope' => ServiceScope::class,
            'volumetric_factor' => 'decimal:2',
            'show_in_widget' => 'bool',
            'position' => 'int',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Service $service): void {
            if ($service->isDirty('code')) {
                throw new LogicException('The code of a service cannot be changed.');
            }
        });
    }

    /**
     * The currency, also one in the trash, so a service always shows it.
     *
     * @return BelongsTo<Currency, $this>
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class)->withTrashed();
    }

    /**
     * The position for a new service: after the last active one.
     */
    public static function nextPosition(): int
    {
        $last = static::query()->max('position');

        return $last === null ? self::POSITION_STEP : min((int) $last + self::POSITION_STEP, self::MAX_POSITION);
    }

    /**
     * @return Builder<static>
     */
    public static function selectableQuery(): Builder
    {
        return static::query();
    }

    /**
     * By position, then by name in the interface language.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('position');
        TranslationSearch::orderBy($query, 'name');
    }

    public function optionLabel(): string
    {
        return $this->name->get();
    }

    protected function extraRestoreGuards(): void
    {
        // Locked, so the currency is not turned off before this service returns.
        $currency = $this->currency()->lock('for share')->firstOrFail();

        if (! $currency->is_active) {
            throw TrashActionDenied::parentInactive($currency);
        }
    }
}
