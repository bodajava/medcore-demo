<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class InvoicePolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'billing.view');
    }

    public function view(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'billing.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'billing.create');
    }

    public function issue(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'billing.update');
    }

    public function cancel(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'billing.cancel');
    }
}
