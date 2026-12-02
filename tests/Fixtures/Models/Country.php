<?php

namespace Tests\Fixtures\Models;

use App\Models\Concerns\UsesTimestampTz;
use App\Support\Translations\AsTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A test-only parent entity with a searchable translated name.
 */
#[Table('fixture_countries')]
#[Fillable(['code', 'name', 'secret_note'])]
class Country extends Model
{
    use UsesTimestampTz;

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
        return $this->hasMany(Region::class, 'fixture_country_id');
    }
}
