<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class PurchaseRequisitionPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-requisitions.view');
    }

    public function view(User $user, PurchaseRequisition $requisition): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-requisitions.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-requisitions.create');
    }

    public function update(User $user, PurchaseRequisition $requisition): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-requisitions.create');
    }

    public function submit(User $user, PurchaseRequisition $requisition): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-requisitions.create');
    }

    public function approve(User $user, PurchaseRequisition $requisition): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-requisitions.approve');
    }

    public function cancel(User $user, PurchaseRequisition $requisition): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-requisitions.create');
    }

    public function convert(User $user, PurchaseRequisition $requisition): bool
    {
        return $this->permissionService->hasPermission($user, 'purchase-orders.create');
    }
}
