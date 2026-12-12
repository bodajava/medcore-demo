<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SupplierReturn;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class SupplierReturnPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'supplier-returns.view');
    }

    public function view(User $user, SupplierReturn $return): bool
    {
        return $this->permissionService->hasPermission($user, 'supplier-returns.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'supplier-returns.manage');
    }

    public function manage(User $user, SupplierReturn $return): bool
    {
        return $this->permissionService->hasPermission($user, 'supplier-returns.manage');
    }
}
