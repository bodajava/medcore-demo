<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Warehouse;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class WarehousePolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'warehouses.view');
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        return $this->permissionService->hasPermission($user, 'warehouses.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'warehouses.manage');
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $this->permissionService->hasPermission($user, 'warehouses.manage');
    }

    public function manageLocations(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'warehouses.manage');
    }
}
