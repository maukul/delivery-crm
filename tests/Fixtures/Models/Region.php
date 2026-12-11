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
use Tests\Fixtures\Factories\RegionFactory;

/**
 * A test-only child entity whose name requires `uk` and `en` and whose code
 * is unique within its country among active records.
 *
 * @property int $id
 * @property int $fixture_country_id
 * @property string $code
 * @property Translations $name
 */
#[Table('fixture_regions')]
#[Fillable(['fixture_country_id', 'code', 'name'])]
#[UseFactory(RegionFactory::class)]
class Region extends Model implements HasTrash
{
    /** @use HasFactory<RegionFactory> */
    use HasFactory, Translatable, Trashable, UsesTimestampTz;

    /**
     * @var list<string>
     */
    protected array $trashChildren = ['districts'];

    /**
     * @var list<string>
     */
    protected array $trashParents = ['country'];

    /**
     * @var list<list<string>>
     */
    protected array $uniqueWhileActive = [['fixture_country_id', 'code']];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => AsTranslations::class.':uk,en',
        ];
    }

    /**
     * @return BelongsTo<Country, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'fixture_country_id');
    }

    /**
     * @return HasMany<District, $this>
     */
    public function districts(): HasMany
    {
        return $this->hasMany(District::class, 'fixture_region_id');
    }

    /**
     * @return HasMany<Shipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'fixture_region_id');
    }
}
