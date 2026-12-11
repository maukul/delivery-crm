<?php

namespace Tests\Fixtures\Models;

use App\Models\Concerns\UsesTimestampTz;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\Fixtures\Factories\ShipmentFactory;

/**
 * A test-only record that refers to a country and optionally a region or a
 * settlement but is not soft deleted itself.
 */
#[Table('fixture_shipments')]
#[Fillable(['fixture_country_id', 'fixture_region_id', 'settlement_id'])]
#[UseFactory(ShipmentFactory::class)]
class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory, UsesTimestampTz;

    /**
     * @return BelongsTo<Country, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'fixture_country_id');
    }

    /**
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'fixture_region_id');
    }
}
