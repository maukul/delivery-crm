<?php

namespace App\Enums;

/**
 * Where a service delivers: within the country or abroad.
 */
enum ServiceScope: string
{
    case Domestic = 'domestic';
    case International = 'international';

    /**
     * The name in the interface language.
     */
    public function label(): string
    {
        return __("ui.dictionaries.services.scope.{$this->value}");
    }
}
