<?php

namespace Tests\Fixtures\Models;

use App\Models\Concerns\UsesTimestampTz;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\Fixtures\Factories\RegionFactory;

/**
 * A test-only child entity whose name requires `uk` and `en`.
 */
#[Table('fixture_regions')]
#[Fillable(['fixture_country_id', 'name'])]
#[UseFactory(RegionFactory::class)]
class Region extends Model
{
    /** @use HasFactory<RegionFactory> */
    use HasFactory, Translatable, UsesTimestampTz;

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
}
