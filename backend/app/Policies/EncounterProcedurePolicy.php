<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class EncounterProcedurePolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'encounter-procedures.create');
    }
}
