<?php

namespace App\Support\Admin;

/**
 * Turns the permissions of page actions into flags for the page.
 */
final class Abilities
{
    /**
     * @param  array<string, string>  $permissions  action => permission
     * @return array<string, bool> action => whether it is allowed
     */
    public static function resolve(PermissionChecker $can, array $permissions): array
    {
        return array_map($can->allows(...), $permissions);
    }
}
