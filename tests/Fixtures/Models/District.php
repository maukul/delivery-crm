<?php

namespace Tests\Fixtures\Models;

use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
use App\Support\Translations\Translations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\Fixtures\Factories\DistrictFactory;

/**
 * A test-only child of a region.
 *
 * @property int $id
 * @property int $fixture_region_id
 * @property Translations $name
 */
#[Table('fixture_districts')]
#[Fillable(['fixture_region_id', 'name'])]
#[UseFactory(DistrictFactory::class)]
class District extends Model implements HasTrash
{
    /** @use HasFactory<DistrictFactory> */
    use HasFactory, Translatable, Trashable, UsesTimestampTz;

    /**
     * @var list<string>
     */
    protected array $trashParents = ['region'];

    /**
     * @var list<string>
     */
    protected array $trashParts = ['notes'];

    /**
     * @var list<string>
     */
    protected array $trashUniqueChecks = ['sameNameInRegion'];

    protected string $trashTitleUsing = 'label';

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
        return $this->belongsTo(Region::class, 'fixture_region_id');
    }

    /**
     * @return HasMany<DistrictNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(DistrictNote::class, 'fixture_district_id');
    }

    /**
     * The name with the region, as the trash shows it.
     */
    public function label(): string
    {
        $region = $this->region()->withTrashed()->first();

        return sprintf('%s (%s)', $this->name->get(), $region?->name->get());
    }

    /**
     * An active district of the region with the same Ukrainian name in any
     * case.
     *
     * @return array{fields: list<string>, record: District}|null
     */
    public function sameNameInRegion(): ?array
    {
        $duplicate = static::query()
            ->whereKeyNot($this->getKey())
            ->where('fixture_region_id', $this->fixture_region_id)
            ->whereRaw("lower(name->>'uk') = lower(?)", [$this->name->get('uk')])
            ->first();

        return $duplicate === null ? null : ['fields' => ['name'], 'record' => $duplicate];
    }
}
