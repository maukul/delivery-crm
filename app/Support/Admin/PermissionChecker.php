<?php

namespace App\Support\Admin;

/**
 * Tells whether the current staff member holds a permission.
 *
 * Menu items and page actions ask through this contract only, so the real
 * roles and permissions can replace the binding without touching them.
 */
interface PermissionChecker
{
    public function allows(string $permission): bool;
}
