<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PatientChronicCondition;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class PatientChronicConditionPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-conditions.manage');
    }

    public function view(User $user, PatientChronicCondition $condition): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-conditions.manage');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-conditions.manage');
    }

    public function update(User $user, PatientChronicCondition $condition): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-conditions.manage');
    }
}
