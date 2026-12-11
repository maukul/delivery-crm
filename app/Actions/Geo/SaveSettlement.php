<?php

namespace App\Actions\Geo;

use App\Models\Geo\Settlement;
use App\Support\Geo\CountryLock;
use App\Support\Geo\SettlementDuplicates;
use App\Support\Geo\SettlementParts;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a settlement together with its alternative names and
 * postal codes, as one change log entry.
 */
final class SaveSettlement
{
    /**
     * @param  array<string, mixed>  $attributes  fields of the settlement
     * @param  list<string|null>  $aliases
     * @param  list<array{code: string|null, primary?: bool|null}>  $postalCodes
     *
     * @throws ValidationException when an active settlement would be duplicated
     */
    public function handle(?Settlement $settlement, array $attributes, array $aliases, array $postalCodes): Settlement
    {
        return DB::transaction(function () use ($settlement, $attributes, $aliases, $postalCodes): Settlement {
            $settlement ??= new Settlement;
            $formerCountry = $settlement->country_id;
            $settlement->fill($attributes);

            CountryLock::forCountries(...array_filter([$formerCountry, $settlement->country_id]));
            $this->rejectDuplicate($settlement);

            $currentAliases = $settlement->exists ? $settlement->aliases()->pluck('name')->all() : [];
            $currentCodes = $settlement->exists ? $settlement->postalCodes()->get() : collect();
            $newAliases = SettlementParts::aliases($aliases, $settlement->name);
            $newCodes = SettlementParts::postalCodes($postalCodes, $currentCodes);

            $changes = $this->partChanges(
                $currentAliases,
                $newAliases,
                $currentCodes->map(fn ($code) => ['code' => $code->code, 'primary' => $code->is_primary])->all(),
                array_map(fn (array $code) => ['code' => $code['code'], 'primary' => $code['primary']], $newCodes),
            );

            $logsItself = ! $settlement->exists || $settlement->isDirty();
            $settlement->pendingPartChanges = $changes;
            $settlement->save();
            $settlement->pendingPartChanges = [];

            if (! $logsItself && $changes !== []) {
                activity($settlement->getActivitylogOptions()->logName)
                    ->performedOn($settlement)
                    ->event('updated')
                    ->withChanges($changes)
                    ->log('updated');
            }

            if (array_key_exists('aliases', $changes['attributes'] ?? [])) {
                $settlement->aliases()->delete();
                $settlement->aliases()->createMany(array_map(
                    fn (string $name, int $index) => ['name' => $name, 'position' => $index + 1],
                    $newAliases,
                    array_keys($newAliases),
                ));
            }

            if (array_key_exists('postal_codes', $changes['attributes'] ?? [])) {
                $settlement->postalCodes()->delete();
                $settlement->postalCodes()->createMany(array_map(
                    fn (array $code) => ['code' => $code['code'], 'is_primary' => $code['primary'], 'position' => $code['position']],
                    $newCodes,
                ));
            }

            return $settlement->unsetRelation('aliases')->unsetRelation('postalCodes');
        });
    }

    /**
     * @throws ValidationException
     */
    private function rejectDuplicate(Settlement $settlement): void
    {
        $duplicate = SettlementDuplicates::find(
            $settlement->country_id,
            $settlement->region_id,
            $settlement->district_id,
            $settlement->name->get('uk'),
            $settlement->id,
        );

        if ($duplicate !== null) {
            throw ValidationException::withMessages([
                'name.uk' => __('geo.settlement.duplicate', ['name' => $duplicate->name->get()]),
            ]);
        }
    }

    /**
     * The parts that change, in the shape of the change log: alternative
     * names as a list, postal codes as a list with the primary one apart.
     * Postal codes keep the order they were added in.
     *
     * @param  list<string>  $currentAliases
     * @param  list<string>  $newAliases
     * @param  list<array{code: string, primary: bool}>  $currentCodes
     * @param  list<array{code: string, primary: bool}>  $newCodes
     * @return array{old?: array<string, mixed>, attributes?: array<string, mixed>}
     */
    private function partChanges(array $currentAliases, array $newAliases, array $currentCodes, array $newCodes): array
    {
        $changes = [];

        if ($currentAliases !== $newAliases) {
            $changes['old']['aliases'] = $currentAliases;
            $changes['attributes']['aliases'] = $newAliases;
        }

        if ($currentCodes !== $newCodes) {
            $changes['old']['postal_codes'] = array_column($currentCodes, 'code');
            $changes['old']['primary_postal_code'] = collect($currentCodes)->firstWhere('primary', true)['code'] ?? null;
            $changes['attributes']['postal_codes'] = array_column($newCodes, 'code');
            $changes['attributes']['primary_postal_code'] = collect($newCodes)->firstWhere('primary', true)['code'] ?? null;
        }

        return $changes;
    }
}
