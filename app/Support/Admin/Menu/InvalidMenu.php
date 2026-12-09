<?php

namespace App\Support\Admin\Menu;

use LogicException;

/**
 * The declared admin menu breaks a rule: a shared icon, key or address, or an unknown route.
 */
final class InvalidMenu extends LogicException
{
    /**
     * @param  list<string>  $problems
     */
    public static function because(array $problems): self
    {
        return new self(implode(PHP_EOL, $problems));
    }
}
