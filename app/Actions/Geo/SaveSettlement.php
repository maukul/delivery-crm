<?php

namespace App\Actions\Geo;

use App\Exceptions\Geo\DuplicateSettlement;
use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Support\Database\ActiveRecordLock;
use App\Support\Geo\CountryLock;
use App\Support\Geo\SettlementDuplicates;
use App\Support\Geo\SettlementParts;
use App\Support\Geo\SettlementPlace;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Creates or updates a settlement together with its alternative names and
 * postal codes, as one change log entry.
 *
 * A settlement with streets moves to another country, region or district
 * only once the staff member has confirmed the count of its streets, which
 * stay with it. Until then the form gets the `transfer` error and the count
 * to send back as `transfer_confirmed`, flashed as `transfer.count`.
 *
 * The settlement and its place are checked again once the countries are
 * locked, as another request may have moved them meanwhile, to the trash
 * too.
 */
final readonly class SaveSettlement
{
    public function __construct(private TransferChildren $transfer) {}

    /**
     * @param  array<string, mixed>  $attributes  fields of the settlement
     * @param  list<string|null>  $aliases
     * @param  list<array{code: string|null, primary?: bool|null}>  $postalCodes
     * @param  int|null  $confirmed  the count of streets the staff member agreed to move
     * @param  array<string, int>|null  $moved  set to what moved along, as TransferChildren::preview() gives it
     *
     * @throws ValidationException when an active settlement would be duplicated or the move is not confirmed
     */
    public function handle(?Settlement $settlement, array $attributes, array $aliases, array $postalCodes, ?int $confirmed = null, ?array &$moved = null): Settlement
    {
        $newPlace = ($settlement === null ? new Settlement : clone $settlement)->fill($attributes)->only(['country_id', 'region_id', 'district_id']);

        try {
            return $this->save($settlement, $attributes, $newPlace, $aliases, $postalCodes, $confirmed, $moved);
        } catch (ValidationException $exception) {
            if ($settlement !== null && isset($exception->errors()['transfer'])) {
                Inertia::flash('transfer', ['count' => array_sum($this->transfer->preview($settlement, $newPlace))]);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, int|null>  $newPlace
     * @param  list<string|null>  $aliases
     * @param  list<array{code: string|null, primary?: bool|null}>  $postalCodes
     * @param  array<string, int>|null  $moved
     */
    private function save(?Settlement $existing, array $attributes, array $newPlace, array $aliases, array $postalCodes, ?int $confirmed, ?array &$moved): Settlement
    {
        return DB::transaction(function () use ($existing, $attributes, $newPlace, $aliases, $postalCodes, $confirmed, &$moved): Settlement {
            CountryLock::forCurrentCountries(fn (): array => $this->countries($existing, (int) $newPlace['country_id']));

            // Read or made anew in every attempt: a failed one leaves its model as if saved.
            if ($existing !== null) {
                ActiveRecordLock::record($existing);
            }

            ActiveRecordLock::parents([
                'country_id' => [Country::class, $newPlace['country_id']],
                'region_id' => [Region::class, $newPlace['region_id'] ?? null],
                'district_id' => [District::class, $newPlace['district_id'] ?? null],
            ]);

            $settlement = $existing ?? new Settlement;
            $settlement->fill($attributes);
            $this->rejectInconsistentPlace($settlement);
            $moved = $this->transfer->confirm($settlement, $newPlace, $confirmed, 'region_id');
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
            $this->transfer->apply($settlement, $newPlace);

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
        }, attempts: 3);
    }

    /**
     * The countries the settlement leaves and enters, as they are now.
     *
     * @return list<int>
     */
    private function countries(?Settlement $settlement, int $newCountryId): array
    {
        if ($settlement === null) {
            return [$newCountryId];
        }

        return [(int) Settlement::withTrashed()->whereKey($settlement->id)->value('country_id'), $newCountryId];
    }

    /**
     * @throws ValidationException
     */
    private function rejectInconsistentPlace(Settlement $settlement): void
    {
        $errors = SettlementPlace::errors($settlement->country_id, $settlement->region_id, $settlement->district_id);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @throws DuplicateSettlement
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
            throw DuplicateSettlement::of($duplicate);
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
