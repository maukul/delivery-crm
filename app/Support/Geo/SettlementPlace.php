<?php

namespace App\Support\Geo;

use App\Models\Geo\District;
use App\Models\Geo\Region;

/**
 * Checks that the region of a settlement belongs to its country and the
 * district to that region (FR-003-32).
 *
 * The answer holds until the end of a transaction only under CountryLock:
 * a region or a district may move at any other time.
 */
final class SettlementPlace
{
    /**
     * @return array<string, string> messages by field, empty when the place is consistent
     */
    public static function errors(int $countryId, ?int $regionId, ?int $districtId): array
    {
        $errors = [];

        if ($regionId !== null && self::parentId(Region::class, $regionId, 'country_id') !== $countryId) {
            $errors['region_id'] = __('geo.settlement.region_country');
        }

        if ($districtId !== null && $regionId === null) {
            $errors['district_id'] = __('geo.settlement.district_without_region');
        } elseif ($districtId !== null && self::parentId(District::class, $districtId, 'region_id') !== $regionId) {
            $errors['district_id'] = __('geo.settlement.district_region');
        }

        return $errors;
    }

    /**
     * Records in the trash count too: whether they may be chosen is not a
     * question of consistency.
     *
     * @param  class-string<Region>|class-string<District>  $model
     */
    private static function parentId(string $model, int $id, string $column): int
    {
        return (int) $model::withTrashed()->whereKey($id)->value($column);
    }
}
