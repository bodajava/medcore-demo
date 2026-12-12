<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class MedicationBatchPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'pharmacy.view');
    }

    public function view(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'pharmacy.view');
    }

    public function manage(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'pharmacy.inventory.manage');
    }
}
