<?php

namespace Tests\Fixtures\Models;

use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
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
}
