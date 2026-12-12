<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Admission;
use App\Models\User;
use App\Services\RBAC\PermissionService;

class AdmissionPolicy
{
    public function __construct(private PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'admissions.view');
    }

    public function view(User $user, Admission $admission): bool
    {
        return $this->permissionService->hasPermission($user, 'admissions.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'admissions.create');
    }

    public function update(User $user, Admission $admission): bool
    {
        return $this->permissionService->hasPermission($user, 'admissions.create')
            || $this->permissionService->hasPermission($user, 'admissions.transfer')
            || $this->permissionService->hasPermission($user, 'admissions.discharge');
    }
}
