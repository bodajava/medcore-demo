<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class InsuranceClaimPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    // Legacy Phase 2-B permission mapping (used by the legacy billing endpoints).

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance.view');
    }

    public function view(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance.manage');
    }

    public function manage(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance.manage');
    }

    // Phase 2-I revenue cycle permission mapping.

    public function viewRevenueCycle(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance-claims.view');
    }

    public function createRevenueCycle(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance-claims.create');
    }

    public function submitRevenueCycle(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance-claims.submit');
    }

    public function adjudicateRevenueCycle(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance-claims.adjudicate');
    }

    public function resubmitRevenueCycle(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'insurance-claims.resubmit');
    }
}
