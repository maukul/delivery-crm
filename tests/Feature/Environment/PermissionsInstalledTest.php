<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\Schema;

it('installs the roles and permissions storage without any entries', function () {
    foreach (['roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Missing table {$table}");
    }

    expect(Role::query()->count())->toBe(0)
        ->and(Permission::query()->count())->toBe(0);
});

it('uses application models for roles and permissions', function () {
    expect(config('permission.models.role'))->toBe(Role::class)
        ->and(config('permission.models.permission'))->toBe(Permission::class);
});
