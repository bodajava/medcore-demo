<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ReorderRule;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class ReorderRulePolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'reorder-rules.view');
    }

    public function view(User $user, ReorderRule $rule): bool
    {
        return $this->permissionService->hasPermission($user, 'reorder-rules.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'reorder-rules.manage');
    }

    public function update(User $user, ReorderRule $rule): bool
    {
        return $this->permissionService->hasPermission($user, 'reorder-rules.manage');
    }
}
