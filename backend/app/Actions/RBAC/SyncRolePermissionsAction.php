<?php

declare(strict_types=1);

namespace App\Actions\RBAC;

use App\Models\Permission;
use App\Models\Role;

class SyncRolePermissionsAction
{
    public function execute(Role $role, array $permissionCodes): void
    {
        $permissionIds = Permission::query()
            ->whereIn('code', $permissionCodes)
            ->pluck('id')
            ->toArray();

        $role->permissions()->sync($permissionIds);
    }
}
