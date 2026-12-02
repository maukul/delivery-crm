<?php

namespace Tests\Fixtures\Models;

use App\Models\Concerns\UsesTimestampTz;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A test-only child entity whose name requires `uk` and `en`.
 */
#[Table('fixture_regions')]
#[Fillable(['fixture_country_id', 'name'])]
class Region extends Model
{
    use UsesTimestampTz;

    /**
     * @return BelongsTo<Country, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'fixture_country_id');
    }
}
