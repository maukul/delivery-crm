<?php

namespace Tests\Fixtures\Models;

use App\Models\Concerns\UsesTimestampTz;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A test-only part of a district: it lives and dies with the district.
 */
#[Table('fixture_district_notes')]
#[Fillable(['text'])]
class DistrictNote extends Model
{
    use UsesTimestampTz;

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'fixture_district_id');
    }
}
