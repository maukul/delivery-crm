<?php

namespace App\Policies;

use App\Models\CargoType;
use App\Models\User;
use App\Support\Admin\PermissionChecker;

/**
 * Who may list, create and edit cargo types. Trash actions follow the trash
 * permissions of the same resource.
 */
class CargoTypePolicy
{
    public function __construct(private PermissionChecker $permissions) {}

    public function viewAny(?User $user): bool
    {
        return $this->permissions->allows('cargo-types.view');
    }

    public function create(?User $user): bool
    {
        return $this->permissions->allows('cargo-types.create');
    }

    public function update(?User $user, CargoType $record): bool
    {
        return $this->permissions->allows('cargo-types.update');
    }
}
