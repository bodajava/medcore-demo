<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Ward;
use App\Services\RBAC\PermissionService;

class WardPolicy
{
    public function __construct(private PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'rooms.view');
    }

    public function view(User $user, Ward $ward): bool
    {
        return $this->permissionService->hasPermission($user, 'rooms.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'rooms.manage');
    }

    public function update(User $user, Ward $ward): bool
    {
        return $this->permissionService->hasPermission($user, 'rooms.manage');
    }
}
