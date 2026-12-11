<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Models\Contracts\Selectable;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
use App\Support\Translations\Translations;
use Database\Factories\DeliveryTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A type of delivery, such as cash on delivery, known by a short code.
 *
 * @property int $id
 * @property string $code
 * @property Translations $name
 */
#[Table('delivery_types')]
#[Fillable(['code', 'name'])]
#[UseFactory(DeliveryTypeFactory::class)]
class DeliveryType extends Model implements HasTrash, Selectable
{
    /** @use HasFactory<DeliveryTypeFactory> */
    use HasFactory, LogsChanges, Translatable, Trashable, UsesTimestampTz;

    /**
     * @var list<string>
     */
    protected array $uniqueWhileActive = ['code'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => AsTranslations::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (DeliveryType $type): void {
            if ($type->isDirty('code')) {
                throw new LogicException('The code of a delivery type cannot be changed.');
            }
        });
    }

    /**
     * @return Builder<static>
     */
    public static function selectableQuery(): Builder
    {
        return static::query();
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
}
