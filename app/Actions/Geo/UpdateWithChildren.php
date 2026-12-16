<?php

namespace App\Actions\Geo;

use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Support\Geo\CountryLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Saves a region or a district from its form. When the parent changes, the
 * children move along in the same transaction, once the staff member has
 * confirmed their count.
 *
 * Until then the form gets the `transfer` error and the count to send back
 * as `transfer_confirmed`, flashed as `transfer.count`.
 */
final readonly class UpdateWithChildren
{
    public function __construct(private TransferChildren $transfer) {}

    /**
     * @param  array<string, mixed>  $attributes  validated fields, the parent column included
     * @return array<string, int> what moved along, as TransferChildren::preview() gives it
     *
     * @throws ValidationException
     */
    public function handle(Region|District $record, array $attributes, ?int $confirmed): array
    {
        $parentField = $record instanceof Region ? 'country_id' : 'region_id';
        $newParent = [$parentField => (int) $attributes[$parentField]];

        try {
            return DB::transaction(function () use ($record, $attributes, $confirmed, $parentField, $newParent): array {
                CountryLock::forCountries(...$this->countries($record, $newParent[$parentField]));

                $moved = $this->transfer->confirm($record, $newParent, $confirmed, $parentField);
                $record->update($attributes);
                $this->transfer->apply($record, $newParent);

                return $moved;
            });
        } catch (ValidationException $exception) {
            if (isset($exception->errors()['transfer'])) {
                Inertia::flash('transfer', ['count' => array_sum($this->transfer->preview($record, $newParent))]);
            }

            throw $exception;
        }
    }

    /**
     * The countries the record leaves and enters.
     *
     * @return list<int>
     */
    private function countries(Region|District $record, int $newParentId): array
    {
        if ($record instanceof Region) {
            return [$record->country_id, $newParentId];
        }

        return Region::withTrashed()
            ->whereKey([$record->region_id, $newParentId])
            ->pluck('country_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }
}
