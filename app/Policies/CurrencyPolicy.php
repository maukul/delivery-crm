<?php

namespace App\Policies;

use App\Models\Currency;
use App\Models\User;
use App\Support\Admin\PermissionChecker;

/**
 * Who may list, create and edit currencies. Trash actions follow the trash
 * permissions of the same resource.
 */
class CurrencyPolicy
{
    public function __construct(private PermissionChecker $permissions) {}

    public function viewAny(?User $user): bool
    {
        return $this->permissions->allows('currencies.view');
    }

    public function create(?User $user): bool
    {
        return $this->permissions->allows('currencies.create');
    }

    public function update(?User $user, Currency $record): bool
    {
        return $this->permissions->allows('currencies.update');
    }
}
