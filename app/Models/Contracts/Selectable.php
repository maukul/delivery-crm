<?php

namespace App\Models\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A record other records may point to through a select field.
 *
 * Relations to such a record are declared `withTrashed()` and show it by
 * `optionLabel()`, so a record chosen earlier keeps its name after it goes
 * to the trash or becomes inactive.
 */
interface Selectable
{
    /**
     * Records that may be chosen in a new value.
     *
     * @return Builder<covariant Model>
     */
    public static function selectableQuery(): Builder;

    /**
     * The name of the record in select options, also for a record in the
     * trash or an inactive one.
     */
    public function optionLabel(): string;
}
