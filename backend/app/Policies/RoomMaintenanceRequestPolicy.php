<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RoomMaintenanceRequest;
use App\Models\User;
use App\Services\RBAC\PermissionService;

class RoomMaintenanceRequestPolicy
{
    public function __construct(private PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'maintenance.view');
    }

    public function view(User $user, RoomMaintenanceRequest $request): bool
    {
        return $this->permissionService->hasPermission($user, 'maintenance.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'maintenance.manage');
    }

    public function update(User $user, RoomMaintenanceRequest $request): bool
    {
        return $this->permissionService->hasPermission($user, 'maintenance.manage');
    }
}
