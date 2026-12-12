<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\InventoryItem;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class InventoryItemPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'inventory-items.view');
    }

    public function view(User $user, InventoryItem $item): bool
    {
        return $this->permissionService->hasPermission($user, 'inventory-items.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'inventory-items.manage');
    }

    public function update(User $user, InventoryItem $item): bool
    {
        return $this->permissionService->hasPermission($user, 'inventory-items.manage');
    }

    public function viewAvailability(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'inventory-stock.view');
    }

    public function adjust(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'inventory-stock.adjust');
    }
}
