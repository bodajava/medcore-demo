<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class InsuranceRemittancePolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance-remittances.view');
    }

    public function view(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance-remittances.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance-remittances.manage');
    }

    public function apply(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance-remittances.manage');
    }

    public function reverse(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance-remittances.manage');
    }
}
