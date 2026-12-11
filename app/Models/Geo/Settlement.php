<?php

namespace App\Models\Geo;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Models\Geo\Concerns\NormalizesGeoText;
use App\Support\Geo\CountryLock;
use App\Support\Geo\SettlementDuplicates;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
use App\Support\Translations\Translations;
use Database\Factories\Geo\SettlementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A city, town or village of a country, optionally in a region and a
 * district of that region, with alternative names and postal codes as its
 * parts.
 *
 * @property int $id
 * @property int $country_id
 * @property int|null $region_id
 * @property int|null $district_id
 * @property Translations $name
 * @property Translations|null $kind
 * @property Translations|null $kind_short
 */
#[Table('settlements')]
#[Fillable(['country_id', 'region_id', 'district_id', 'name', 'kind', 'kind_short'])]
#[UseFactory(SettlementFactory::class)]
class Settlement extends Model implements HasTrash
{
    /** @use HasFactory<SettlementFactory> */
    use HasFactory, LogsChanges, NormalizesGeoText, Translatable, Trashable, UsesTimestampTz;

    /**
     * @var list<string>
     */
    protected array $trashChildren = ['streets'];

    /**
     * @var list<string>
     */
    protected array $trashParents = ['country', 'region', 'district'];

    /**
     * @var list<string>
     */
    protected array $trashParts = ['aliases', 'postalCodes'];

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
            'kind' => AsTranslations::class,
            'kind_short' => AsTranslations::class,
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
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * @return HasMany<SettlementAlias, $this>
     */
    public function aliases(): HasMany
    {
        return $this->hasMany(SettlementAlias::class)->orderBy('position');
    }

    /**
     * @return HasMany<SettlementPostalCode, $this>
     */
    public function postalCodes(): HasMany
    {
        return $this->hasMany(SettlementPostalCode::class)->orderBy('position');
    }

    /**
     * @return HasMany<Street, $this>
     */
    public function streets(): HasMany
    {
        return $this->hasMany(Street::class);
    }

    /**
     * An active settlement this one would duplicate (FR-003-33), which
     * blocks restoring it. The country stays locked until the restore
     * commits.
     *
     * @return array{fields: list<string>, record: Settlement}|null
     */
    public function duplicateOnRestore(): ?array
    {
        CountryLock::forCountries($this->country_id);
        $duplicate = SettlementDuplicates::find($this->country_id, $this->region_id, $this->district_id, $this->name->get('uk'), $this->id);

        return $duplicate === null ? null : ['fields' => ['name'], 'record' => $duplicate];
    }
}
