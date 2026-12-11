<?php

namespace App\Actions\Geo;

use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Support\Geo\SettlementDuplicates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;

/**
 * Moves the children of a region, district or settlement along with it when
 * its parent changes, all or nothing.
 *
 * The caller runs one transaction with the countries locked (CountryLock):
 * confirm(), then saves the record with its new parent, then apply(). The
 * keys between settlements and their region and district are checked at
 * commit, so the record may move before its children.
 */
final class TransferChildren
{
    private const CHUNK = 500;

    /**
     * Records that move along with the record, per table, the trash
     * included; empty when the parent does not change.
     *
     * @param  array<string, int|null>  $newParent  the new parent columns of the record
     * @return array<string, int>
     */
    public function preview(Model $record, array $newParent): array
    {
        if (! $this->parentChanges($record, $newParent)) {
            return [];
        }

        $counts = match (true) {
            $record instanceof Region => [
                'districts' => $record->districts()->withTrashed()->count(),
                'settlements' => $record->settlements()->withTrashed()->count(),
            ],
            $record instanceof District => ['settlements' => $record->settlements()->withTrashed()->count()],
            $record instanceof Settlement => ['streets' => $record->streets()->withTrashed()->count()],
            default => [],
        };

        return array_filter($counts);
    }

    /**
     * Active settlements that would duplicate an active one after the move
     * (FR-003-33), each with the settlement it would duplicate.
     *
     * @param  array<string, int|null>  $newParent
     * @return list<array{settlement: Settlement, duplicate: Settlement}>
     */
    public function conflicts(Model $record, array $newParent): array
    {
        if (! $this->parentChanges($record, $newParent) || $record instanceof Settlement) {
            return [];
        }

        $conflicts = [];
        $region = $this->newRegion($record, $newParent);

        // Uniqueness holds among active records only, so settlements in the
        // trash move without a check.
        $this->movingSettlements($record)->withoutTrashed()->each(function (Settlement $settlement) use ($record, $newParent, $region, &$conflicts): void {
            $place = $this->newPlace($record, $newParent, $settlement, $region);
            $duplicate = SettlementDuplicates::find($place['country_id'], $place['region_id'], $settlement->district_id, $settlement->name->get('uk'), $settlement->id);

            if ($duplicate !== null) {
                $conflicts[] = ['settlement' => $settlement, 'duplicate' => $duplicate];
            }
        });

        return $conflicts;
    }

    /**
     * Require the staff member to confirm the move of exactly the records
     * that move now, and reject a move that would duplicate settlements.
     *
     * @param  array<string, int|null>  $newParent
     * @param  string  $parentField  the form field of the new parent, for the conflict error
     * @return array<string, int> what moves along, as preview() gives it
     *
     * @throws ValidationException under `transfer` until confirmed, or under the parent field on a conflict
     */
    public function confirm(Model $record, array $newParent, ?int $confirmed, string $parentField): array
    {
        $preview = $this->preview($record, $newParent);

        if ($preview !== [] && $confirmed !== array_sum($preview)) {
            throw ValidationException::withMessages([
                'transfer' => __('geo.transfer.confirm', ['items' => self::describe($preview)]),
            ]);
        }

        $conflicts = $this->conflicts($record, $newParent);

        if ($conflicts !== []) {
            throw ValidationException::withMessages([
                $parentField => __('geo.transfer.conflict', ['pairs' => implode('; ', array_map(
                    fn (array $conflict): string => "{$conflict['settlement']->label()} — {$conflict['duplicate']->label()}",
                    $conflicts,
                ))]),
            ]);
        }

        return $preview;
    }

    /**
     * Give the settlements of a moved region or district their new region
     * and country, each through Eloquent so the change log sees it.
     * Districts follow their region and streets their settlement as they are.
     *
     * @param  array<string, int|null>  $newParent
     */
    public function apply(Model $record, array $newParent): void
    {
        if ($record instanceof Settlement) {
            return;
        }

        $region = $this->newRegion($record, $newParent);

        $this->movingSettlements($record)->chunkById(self::CHUNK, function (Collection $settlements) use ($record, $newParent, $region): void {
            foreach ($settlements as $settlement) {
                /** @var Settlement $settlement */
                $place = $this->newPlace($record, $newParent, $settlement, $region);
                $settlement->update(['country_id' => $place['country_id'], 'region_id' => $place['region_id']]);
            }
        });
    }

    /**
     * The types and counts in the interface language: «населені пункти — 40».
     *
     * @param  array<string, int>  $counts
     */
    public static function describe(array $counts): string
    {
        return implode(', ', array_map(
            fn (string $table, int $count): string => __('trash.count', [
                'type' => Lang::has("models.{$table}") ? __("models.{$table}") : $table,
                'count' => $count,
            ]),
            array_keys($counts),
            $counts,
        ));
    }

    /**
     * @param  array<string, int|null>  $newParent
     */
    private function parentChanges(Model $record, array $newParent): bool
    {
        if (! $record->exists) {
            return false;
        }

        foreach ($newParent as $column => $value) {
            $original = $record->getOriginal($column);

            // Ids from a request may come as strings.
            if (($original === null) !== ($value === null) || (string) $original !== (string) $value) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Builder<Settlement>
     */
    private function movingSettlements(Model $record): Builder
    {
        return Settlement::withTrashed()->where($record instanceof Region ? 'region_id' : 'district_id', $record->getKey());
    }

    /**
     * The new region of a moved district, read once per move.
     *
     * @param  array<string, int|null>  $newParent
     */
    private function newRegion(Model $record, array $newParent): ?Region
    {
        return $record instanceof District ? Region::query()->withTrashed()->findOrFail($newParent['region_id']) : null;
    }

    /**
     * Where a child settlement ends up.
     *
     * @param  array<string, int|null>  $newParent
     * @return array{country_id: int, region_id: int|null}
     */
    private function newPlace(Model $record, array $newParent, Settlement $settlement, ?Region $region): array
    {
        if ($record instanceof Region || $region === null) {
            return ['country_id' => (int) $newParent['country_id'], 'region_id' => $settlement->region_id];
        }

        return ['country_id' => $region->country_id, 'region_id' => $region->id];
    }
}
