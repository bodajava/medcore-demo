<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class AccountingPeriodPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'accounting.view');
    }

    public function view(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'accounting.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'accounting.manage');
    }

    public function close(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'accounting.period.close');
    }

    public function lock(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'accounting.period.close');
    }
}
