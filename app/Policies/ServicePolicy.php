<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;
use App\Support\Admin\PermissionChecker;

/**
 * Who may list, create and edit services. Trash actions follow the trash
 * permissions of the same resource.
 */
class ServicePolicy
{
    public function __construct(private PermissionChecker $permissions) {}

    public function viewAny(?User $user): bool
    {
        return $this->permissions->allows('services.view');
    }

    public function create(?User $user): bool
    {
        return $this->permissions->allows('services.create');
    }

    public function update(?User $user, Service $record): bool
    {
        return $this->permissions->allows('services.update');
    }
}
