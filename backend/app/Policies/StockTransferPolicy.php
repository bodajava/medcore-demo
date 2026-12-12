<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StockTransfer;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class StockTransferPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-transfers.view');
    }

    public function view(User $user, StockTransfer $transfer): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-transfers.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-transfers.create');
    }

    public function approve(User $user, StockTransfer $transfer): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-transfers.approve');
    }

    public function ship(User $user, StockTransfer $transfer): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-transfers.ship');
    }

    public function receive(User $user, StockTransfer $transfer): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-transfers.receive');
    }

    public function cancel(User $user, StockTransfer $transfer): bool
    {
        return $this->permissionService->hasPermission($user, 'stock-transfers.approve');
    }
}
