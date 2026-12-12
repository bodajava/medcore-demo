<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class PatientInsurancePolicyPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-policies.view');
    }

    public function view(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-policies.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-policies.manage');
    }

    public function update(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-policies.manage');
    }

    public function verify(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-policies.manage');
    }

    public function deactivate(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-policies.manage');
    }

    public function runEligibility(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'eligibility-checks.create');
    }
}
