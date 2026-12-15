<?php

namespace App\Models\Geo;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Models\Contracts\Labelled;
use App\Models\Geo\Concerns\NormalizesGeoText;
use App\Models\Geo\Concerns\ReadsTrashedParents;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
use App\Support\Translations\Translations;
use Database\Factories\Geo\DistrictFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A district (raion) of a region; its name is unique within the region.
 *
 * @property int $id
 * @property int $region_id
 * @property Translations $name
 */
#[Table('districts')]
#[Fillable(['region_id', 'name'])]
#[UseFactory(DistrictFactory::class)]
class District extends Model implements HasTrash, Labelled
{
    /** @use HasFactory<DistrictFactory> */
    use HasFactory, LogsChanges, NormalizesGeoText, ReadsTrashedParents, Translatable, Trashable, UsesTimestampTz;

    /**
     * @var list<string>
     */
    protected array $trashChildren = ['settlements'];

    /**
     * @var list<string>
     */
    protected array $trashParents = ['region'];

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
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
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
            ->where('region_id', $this->region_id)
            ->whereRaw("lower(name->>'uk') = lower(?)", [$this->name->get('uk')])
            ->first();

        return $duplicate === null ? null : ['fields' => ['name'], 'record' => $duplicate];
    }

    /**
     * «Броварський (Київська)».
     */
    public function label(?string $locale = null): string
    {
        /** @var Region|null $region */
        $region = $this->parentWithTrashed('region');

        return $region === null ? $this->name->get($locale) : sprintf('%s (%s)', $this->name->get($locale), $region->name->get($locale));
    }
}
