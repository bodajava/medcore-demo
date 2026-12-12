<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Bed;
use App\Models\User;
use App\Services\RBAC\PermissionService;

class BedPolicy
{
    public function __construct(private PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'rooms.view');
    }

    public function view(User $user, Bed $bed): bool
    {
        return $this->permissionService->hasPermission($user, 'rooms.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'rooms.manage');
    }

    public function update(User $user, Bed $bed): bool
    {
        return $this->permissionService->hasPermission($user, 'rooms.manage');
    }
}
