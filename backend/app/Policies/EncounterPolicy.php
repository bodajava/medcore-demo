<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Encounter;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class EncounterPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'encounters.view');
    }

    public function view(User $user, Encounter $encounter): bool
    {
        return $this->permissionService->hasPermission($user, 'encounters.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'encounters.create');
    }

    public function update(User $user, Encounter $encounter): bool
    {
        return $this->permissionService->hasPermission($user, 'encounters.update');
    }

    public function sign(User $user, Encounter $encounter): bool
    {
        return $this->permissionService->hasPermission($user, 'encounters.sign');
    }

    public function amend(User $user, Encounter $encounter): bool
    {
        return $this->permissionService->hasPermission($user, 'encounters.amend');
    }

    public function cancel(User $user, Encounter $encounter): bool
    {
        return $this->permissionService->hasPermission($user, 'encounters.cancel');
    }
}
