<?php

namespace App\Models\Geo;

use App\Models\Concerns\UsesTimestampTz;
use App\Models\Geo\Concerns\NormalizesGeoText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Another name a settlement is known by, such as a former or Russian one.
 * A part of the settlement: it has no trash or change log of its own.
 *
 * @property int $id
 * @property int $settlement_id
 * @property string $name
 * @property int $position
 */
#[Table('settlement_aliases')]
#[Fillable(['name', 'position'])]
class SettlementAlias extends Model
{
    use NormalizesGeoText, UsesTimestampTz;

    /**
     * @var list<string>
     */
    protected array $geoTextAttributes = ['name'];

    /**
     * @return BelongsTo<Settlement, $this>
     */
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
    }
}
