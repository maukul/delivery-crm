<?php

namespace App\Support\Geo;

use App\Models\Geo\Settlement;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finds an active settlement that a new or changed one would duplicate.
 *
 * Two settlements of a country with the same Ukrainian name, compared
 * without case, are duplicates at the level of the less specific of them:
 * in the country when either has no region; otherwise in the region when
 * either has no district; otherwise in the district.
 *
 * Database indexes catch duplicates at the same level only. Call this under
 * CountryLock, so two saves cannot both pass the check.
 */
final class SettlementDuplicates
{
    public static function find(int $countryId, ?int $regionId, ?int $districtId, string $nameUk, ?int $exceptId = null): ?Settlement
    {
        $name = mb_strtolower(trim(GeoText::normalize($nameUk)));

        return Settlement::query()
            ->where('country_id', $countryId)
            ->whereRaw("lower(name->>'uk') = ?", [$name])
            ->when($exceptId !== null, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->when($regionId !== null, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereNull('region_id')
                ->orWhere(fn (Builder $query) => $query
                    ->where('region_id', $regionId)
                    ->when($districtId !== null, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                        ->whereNull('district_id')
                        ->orWhere('district_id', $districtId))))))
            ->orderBy('id')
            ->first();
    }
}
