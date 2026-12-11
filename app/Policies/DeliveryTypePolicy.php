<?php

namespace App\Policies;

use App\Models\DeliveryType;
use App\Models\User;
use App\Support\Admin\PermissionChecker;

/**
 * Who may list, create and edit delivery types. Trash actions follow the trash
 * permissions of the same resource.
 */
class DeliveryTypePolicy
{
    public function __construct(private PermissionChecker $permissions) {}

    public function viewAny(?User $user): bool
    {
        return $this->permissions->allows('delivery-types.view');
    }

    public function create(?User $user): bool
    {
        return $this->permissions->allows('delivery-types.create');
    }

    public function update(?User $user, DeliveryType $record): bool
    {
        return $this->permissions->allows('delivery-types.update');
    }
}
