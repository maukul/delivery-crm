<?php

namespace App\Models\Concerns;

use Illuminate\Support\Carbon;

/**
 * Serializes dates with their UTC offset so timestamptz columns keep the
 * exact moment, and reads them back in the application timezone.
 */
trait UsesTimestampTz
{
    public function getDateFormat(): string
    {
        return 'Y-m-d H:i:sP';
    }

    /**
     * @param  mixed  $value
     */
    protected function asDateTime($value): Carbon
    {
        return parent::asDateTime($value)->setTimezone(config('app.timezone'));
    }
}
