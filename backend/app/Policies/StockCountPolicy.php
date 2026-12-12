<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StockCount;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class StockCountPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-counts.view');
    }

    public function view(User $user, StockCount $count): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-counts.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-counts.create');
    }

    public function submit(User $user, StockCount $count): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-counts.create');
    }

    public function approve(User $user, StockCount $count): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-counts.approve');
    }

    public function post(User $user, StockCount $count): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-counts.post');
    }
}
