<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class PurchaseOrderPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-orders.view');
    }

    public function view(User $user, PurchaseOrder $order): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-orders.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-orders.create');
    }

    public function update(User $user, PurchaseOrder $order): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-orders.create');
    }

    public function approve(User $user, PurchaseOrder $order): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-orders.approve');
    }

    public function send(User $user, PurchaseOrder $order): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-orders.send');
    }

    public function cancel(User $user, PurchaseOrder $order): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-orders.approve');
    }
}
