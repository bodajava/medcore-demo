<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PatientAllergy;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class PatientAllergyPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-allergies.manage');
    }

    public function view(User $user, PatientAllergy $allergy): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-allergies.manage');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-allergies.manage');
    }

    public function update(User $user, PatientAllergy $allergy): bool
    {
        return $this->permissionService->hasPermission($user, 'patient-allergies.manage');
    }
}
