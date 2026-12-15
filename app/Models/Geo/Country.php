<?php

namespace App\Models\Geo;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Models\Contracts\Labelled;
use App\Models\Geo\Concerns\NormalizesGeoText;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
use App\Support\Translations\Translations;
use Database\Factories\Geo\CountryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A country with its ISO 3166-1 alpha-2 code, unique among active
 * countries.
 *
 * @property int $id
 * @property string $code
 * @property Translations $name
 */
#[Table('countries')]
#[Fillable(['code', 'name'])]
#[UseFactory(CountryFactory::class)]
class Country extends Model implements HasTrash, Labelled
{
    /** @use HasFactory<CountryFactory> */
    use HasFactory, LogsChanges, NormalizesGeoText, Translatable, Trashable, UsesTimestampTz;

    /**
     * @var list<string>
     */
    protected array $trashChildren = ['regions', 'settlements'];

    /**
     * @var list<string>
     */
    protected array $uniqueWhileActive = ['code'];

    /**
     * @var list<string>
     */
    protected array $geoTextAttributes = ['name'];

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
     * @return HasMany<Region, $this>
     */
    public function regions(): HasMany
    {
        return $this->hasMany(Region::class);
    }

    /**
     * @return HasMany<Settlement, $this>
     */
    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    /**
     * «Україна (UA)».
     */
    public function label(?string $locale = null): string
    {
        return sprintf('%s (%s)', $this->name->get($locale), $this->code);
    }
}
