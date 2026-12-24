<?php

namespace App\Actions\Geo;

use App\Exceptions\Geo\DuplicateSettlement;
use App\Models\Geo\Settlement;

/**
 * Creates a settlement from the form of another module, with at most one
 * postal code, which becomes the primary one.
 */
final readonly class CreateSettlementFromForm
{
    public function __construct(private SaveSettlement $save) {}

    /**
     * @param  array<string, mixed>  $attributes  fields of the settlement
     *
     * @throws DuplicateSettlement when an active settlement would be duplicated
     */
    public function handle(array $attributes, ?string $postalCode): Settlement
    {
        $postalCodes = $postalCode === null ? [] : [['code' => $postalCode, 'primary' => true]];

        return $this->save->handle(null, $attributes, [], $postalCodes);
    }
}
