<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class LabOrderPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'laboratory.view');
    }

    public function view(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'laboratory.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'laboratory.order');
    }

    public function collect(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'laboratory.collect');
    }

    public function result(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'laboratory.result');
    }

    public function verify(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'laboratory.verify');
    }

    public function cancel(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'laboratory.order');
    }
}
