<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\RBAC\PermissionService;
use Illuminate\Auth\Access\HandlesAuthorization;

class SupplierInvoicePolicy
{
    use HandlesAuthorization;

    public function __construct(private readonly PermissionService $permissionService) {}

    public function viewAny(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'supplier-invoices.view');
    }

    public function view(User $user, SupplierInvoice $invoice): bool
    {
        return $this->permissionService->hasPermission($user, 'supplier-invoices.view');
    }

    public function create(User $user): bool
    {
        return $this->permissionService->hasPermission($user, 'supplier-invoices.create');
    }

    public function match(User $user, SupplierInvoice $invoice): bool
    {
        return $this->permissionService->hasPermission($user, 'supplier-invoices.approve');
    }

    public function approve(User $user, SupplierInvoice $invoice): bool
    {
        return $this->permissionService->hasPermission($user, 'supplier-invoices.approve');
    }
}
