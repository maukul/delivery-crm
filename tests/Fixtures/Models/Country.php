<?php

namespace Tests\Fixtures\Models;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Models\Contracts\Selectable;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
use App\Support\Translations\Translations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\Fixtures\Factories\CountryFactory;

/**
 * A test-only parent entity with a searchable translated name, a code that
 * is unique among active records and an optional area, with a change log
 * that keeps the secret note out.
 *
 * @property int $id
 * @property string $code
 * @property Translations $name
 * @property ?Translations $nickname
 * @property ?string $area
 */
#[Table('fixture_countries')]
#[Fillable(['code', 'name', 'nickname', 'area', 'secret_note'])]
#[UseFactory(CountryFactory::class)]
class Country extends Model implements HasTrash, Selectable
{
    /** @use HasFactory<CountryFactory> */
    use HasFactory, LogsChanges, Translatable, Trashable, UsesTimestampTz;

    /**
     * @var list<string>
     */
    protected array $trashChildren = ['regions'];

    /**
     * @var list<string>
     */
    protected array $uniqueWhileActive = ['code'];

    /**
     * @var list<string>
     */
    protected array $secretAttributes = ['secret_note'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => AsTranslations::class,
            'nickname' => AsTranslations::class,
            'area' => 'decimal:3',
        ];
    }

    /**
     * @return HasMany<Region, $this>
     */
    public function regions(): HasMany
    {
        return $this->hasMany(Region::class, 'fixture_country_id');
    }

    /**
     * @return HasMany<Shipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'fixture_country_id');
    }

    /**
     * @return Builder<static>
     */
    public static function selectableQuery(): Builder
    {
        return static::query();
    }

    public function optionLabel(): string
    {
        return $this->trashTitle();
    }
}
