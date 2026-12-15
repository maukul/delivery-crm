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
use Database\Factories\Geo\RegionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A region (oblast) of a country; its name is unique within the country.
 *
 * @property int $id
 * @property int $country_id
 * @property Translations $name
 */
#[Table('regions')]
#[Fillable(['country_id', 'name'])]
#[UseFactory(RegionFactory::class)]
class Region extends Model implements HasTrash, Labelled
{
    /** @use HasFactory<RegionFactory> */
    use HasFactory, LogsChanges, NormalizesGeoText, Translatable, Trashable, UsesTimestampTz;

    /**
     * @var list<string>
     */
    protected array $trashChildren = ['districts', 'settlements'];

    /**
     * @var list<string>
     */
    protected array $trashParents = ['country'];

    /**
     * @var list<string>
     */
    protected array $geoTextAttributes = ['name'];

    /**
     * @var list<string>
     */
    protected array $trashUniqueChecks = ['duplicateOnRestore'];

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
     * @return BelongsTo<Country, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * @return HasMany<District, $this>
     */
    public function districts(): HasMany
    {
        return $this->hasMany(District::class);
    }

    /**
     * @return HasMany<Settlement, $this>
     */
    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    /**
     * An active record with the same name in the same parent, which blocks
     * restoring this one.
     *
     * @return array{fields: list<string>, record: self}|null
     */
    public function duplicateOnRestore(): ?array
    {
        $duplicate = static::query()
            ->whereKeyNot($this->getKey())
            ->where('country_id', $this->country_id)
            ->whereRaw("lower(name->>'uk') = lower(?)", [$this->name->get('uk')])
            ->first();

        return $duplicate === null ? null : ['fields' => ['name'], 'record' => $duplicate];
    }

    /**
     * The name of the region.
     */
    public function label(?string $locale = null): string
    {
        return $this->name->get($locale);
    }
}
