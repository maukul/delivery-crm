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
use App\Support\Translations\TranslationSearch;
use Database\Factories\CargoTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A type of cargo, such as documents or pallets, known by its name only.
 *
 * @property int $id
 * @property Translations $name
 */
#[Table('cargo_types')]
#[Fillable(['name'])]
#[UseFactory(CargoTypeFactory::class)]
class CargoType extends Model implements HasTrash, Selectable
{
    /** @use HasFactory<CargoTypeFactory> */
    use HasFactory, LogsChanges, Translatable, Trashable, UsesTimestampTz;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => AsTranslations::class,
        ];
    }

    /**
     * @return Builder<static>
     */
    public static function selectableQuery(): Builder
    {
        return static::query();
    }

    /**
     * By name in the interface language.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        TranslationSearch::orderBy($query, 'name');
    }

    public function optionLabel(): string
    {
        return $this->name->get();
    }
}
