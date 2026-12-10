<?php

namespace Tests\Support\Admin;

use App\Support\Admin\PermissionChecker;

/**
 * Grants only the permissions a test lists.
 */
final readonly class FakePermissions implements PermissionChecker
{
    /**
     * @param  list<string>  $granted
     */
    public function __construct(private array $granted) {}

    public function allows(string $permission): bool
    {
        return in_array($permission, $this->granted, true);
    }
}
