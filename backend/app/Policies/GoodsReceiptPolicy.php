<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\GoodsReceipt;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class GoodsReceiptPolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'goods-receipts.view');
    }

    public function view(User $user, GoodsReceipt $receipt): bool
    {
        return $this->permissionService->hasPermission($user, 'goods-receipts.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'goods-receipts.create');
    }

    public function inspect(User $user, GoodsReceipt $receipt): bool
    {
        return $this->permissionService->hasPermission($user, 'goods-receipts.inspect');
    }

    public function post(User $user, GoodsReceipt $receipt): bool
    {
        return $this->permissionService->hasPermission($user, 'goods-receipts.post');
    }
}
