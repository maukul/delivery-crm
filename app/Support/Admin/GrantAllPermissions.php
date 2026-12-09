<?php

namespace App\Support\Admin;

/**
 * Grants every permission while the admin has no sign-in and no roles.
 */
final class GrantAllPermissions implements PermissionChecker
{
    public function allows(string $permission): bool
    {
        return true;
    }
}
