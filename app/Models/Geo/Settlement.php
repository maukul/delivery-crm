<?php

namespace App\Models\Geo;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Models\Contracts\Labelled;
use App\Models\Geo\Concerns\NormalizesGeoText;
use App\Models\Geo\Concerns\ReadsTrashedParents;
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
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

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
class Settlement extends Model implements HasTrash, Labelled
{
    /** @use HasFactory<SettlementFactory> */
    use HasFactory, LogsChanges, NormalizesGeoText, ReadsTrashedParents, Translatable, Trashable, UsesTimestampTz;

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

    protected string $trashTitleUsing = 'label';

    /**
     * @var list<string>
     */
    protected array $trashTitleParents = ['country', 'region', 'district'];

    /**
     * @var list<string>
     */
    protected array $trashUniqueChecks = ['duplicateOnRestore'];

    /**
     * Changes of alternative names and postal codes that the next log entry
     * of this save carries along with the fields, as `old` and `attributes`.
     *
     * @var array{old?: array<string, mixed>, attributes?: array<string, mixed>}
     */
    public array $pendingPartChanges = [];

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
     * blocks restoring it. Inside a transaction, such as RestoreFromTrash,
     * the country stays locked until the restore commits; a bare restore()
     * outside one checks without a lock.
     *
     * @return array{fields: list<string>, record: Settlement}|null
     */
    public function duplicateOnRestore(): ?array
    {
        if (DB::transactionLevel() > 0) {
            CountryLock::forCountries($this->country_id);
        }

        $duplicate = SettlementDuplicates::find($this->country_id, $this->region_id, $this->district_id, $this->name->get('uk'), $this->id);

        return $duplicate === null ? null : ['fields' => ['name'], 'record' => $duplicate];
    }

    /**
     * Add the pending changes of the parts to the entry the change log is
     * about to write for this save.
     */
    public function beforeActivityLogged(Activity $activity, string $eventName): void
    {
        if ($this->pendingPartChanges === [] || ! in_array($eventName, ['created', 'updated'], true)) {
            return;
        }

        $changes = collect($activity->attribute_changes ?? []);

        foreach ($this->pendingPartChanges as $side => $values) {
            if ($eventName === 'created' && $side === 'old') {
                continue;
            }

            $changes->put($side, [...(array) $changes->get($side, []), ...$values]);
        }

        $activity->attribute_changes = $changes;
    }

    /**
     * The short kind, the name and where it is: «м. Бровари (Київська)»,
     * «с. Гора (Бориспільський, Київська)», «Київ (Україна)».
     */
    public function label(?string $locale = null): string
    {
        /** @var District|null $district */
        $district = $this->parentWithTrashed('district');
        /** @var Region|null $region */
        $region = $this->parentWithTrashed('region');
        /** @var Country|null $country */
        $country = $this->parentWithTrashed('country');

        $place = match (true) {
            $district !== null => [$district->name->get($locale), $region?->name->get($locale)],
            $region !== null => [$region->name->get($locale)],
            default => [$country?->name->get($locale)],
        };
        $name = trim(($this->kind_short?->get($locale) ?? '').' '.$this->name->get($locale));
        $place = implode(', ', array_filter($place, fn (?string $part): bool => $part !== null && $part !== ''));

        return $place === '' ? $name : "{$name} ({$place})";
    }
}
