<?php

namespace Tests\Fixtures\Models;

use App\Models\Concerns\UsesTimestampTz;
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
     * @return HasMany<Region, $this>
     */
    public function regions(): HasMany
    {
        return $this->hasMany(Region::class, 'fixture_country_id');
    }
}
