<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Exceptions\Inventory\WarehouseAccessDeniedException;
use App\Models\Branch;
use App\Models\Warehouse;
use App\Services\Tenant\TenantContext;

/**
 * Guards warehouse access against the active tenant branch.
 *
 * A branch may only access warehouses that belong to its own company and
 * branch. The active tenant branch from the request context is authoritative.
 */
final class WarehouseAccessGuard
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function assertAccessible(Warehouse $warehouse): void
    {
        $branchUuid = $this->tenantContext->getBranchUuid();

        if ($branchUuid === null) {
            return;
        }

        $activeBranch = Branch::query()->where('uuid', $branchUuid)->first();

        if ($activeBranch === null) {
            return;
        }

        if ($activeBranch->company_id !== $warehouse->company_id || $activeBranch->id !== $warehouse->branch_id) {
            throw new WarehouseAccessDeniedException;
        }
    }
}
