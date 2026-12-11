<?php

namespace App\Models;

use App\Exceptions\TrashActionDenied;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Models\Contracts\Selectable;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
use App\Support\Translations\Translations;
use Carbon\CarbonImmutable;
use Database\Factories\CurrencyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A currency with its rate in hryvnias for one unit.
 *
 * The hryvnia is the base currency: its rate is always one, it is always
 * active and it never goes to the trash. The database enforces the same.
 *
 * @property int $id
 * @property string $code
 * @property Translations $name
 * @property string $rate
 * @property bool $is_active
 * @property CarbonImmutable $rate_changed_at
 */
#[Table('currencies')]
#[Fillable(['code', 'name', 'rate', 'is_active'])]
#[UseFactory(CurrencyFactory::class)]
class Currency extends Model implements HasTrash, Selectable
{
    /** @use HasFactory<CurrencyFactory> */
    use HasFactory, LogsChanges, Translatable, Trashable, UsesTimestampTz;

    /**
     * The code of the base currency.
     */
    public const string BASE = 'UAH';

    /**
     * @var list<string>
     */
    protected array $uniqueWhileActive = ['code'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => AsTranslations::class,
            'rate' => 'decimal:6',
            'is_active' => 'bool',
            'rate_changed_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Currency $currency): void {
            if (! $currency->exists || $currency->isDirty('rate')) {
                $currency->rate_changed_at = CarbonImmutable::now();
            }
        });

        static::updating(function (Currency $currency): void {
            $currency->guardUpdate();
        });
    }

    public function isBase(): bool
    {
        return $this->code === self::BASE;
    }

    /**
     * @return Builder<static>
     */
    public static function selectableQuery(): Builder
    {
        return static::query()->where('is_active', true);
    }

    /**
     * Code order, the same in every database collation.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderByRaw('code COLLATE "C"')->orderBy('id');
    }

    public function optionLabel(): string
    {
        return $this->code.' — '.$this->name->get();
    }

    /**
     * The code never changes; the base currency keeps its rate and state.
     */
    protected function guardUpdate(): void
    {
        if ($this->isDirty('code')) {
            throw new LogicException('The code of a currency cannot be changed.');
        }

        if ($this->getOriginal('code') === self::BASE && ($this->isDirty('rate') || ! $this->is_active)) {
            throw new LogicException('The base currency keeps the rate of one and stays active.');
        }
    }

    protected function extraMoveToTrashGuards(): void
    {
        if ($this->isBase()) {
            throw TrashActionDenied::protectedRecord($this);
        }
    }
}
