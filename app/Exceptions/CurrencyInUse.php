<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A currency cannot become inactive while active services use it.
 */
final class CurrencyInUse extends RuntimeException
{
    public function __construct(public readonly int $services)
    {
        parent::__construct("The currency is used by {$services} active services.");
    }

    public function translatedMessage(): string
    {
        return trans_choice('ui.dictionaries.currencies.in_use', $this->services, ['count' => $this->services]);
    }
}
