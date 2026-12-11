<?php

namespace App\Models\Geo;

use App\Models\Concerns\UsesTimestampTz;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A postal code of a settlement; one of them is primary. A part of the
 * settlement: it has no trash or change log of its own.
 *
 * @property int $id
 * @property int $settlement_id
 * @property string $code
 * @property bool $is_primary
 * @property int $position
 */
#[Table('settlement_postal_codes')]
#[Fillable(['code', 'is_primary', 'position'])]
class SettlementPostalCode extends Model
{
    use UsesTimestampTz;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Settlement, $this>
     */
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
    }
}
