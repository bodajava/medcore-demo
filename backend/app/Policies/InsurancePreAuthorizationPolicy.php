<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class InsurancePreAuthorizationPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'pre-authorizations.view');
    }

    public function view(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'pre-authorizations.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'pre-authorizations.create');
    }

    public function update(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'pre-authorizations.create');
    }

    public function submit(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'pre-authorizations.create');
    }

    public function decide(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'pre-authorizations.decide');
    }
}
