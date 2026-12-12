<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class LabResultPolicy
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

    public function amend(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'laboratory.amend');
    }
}
