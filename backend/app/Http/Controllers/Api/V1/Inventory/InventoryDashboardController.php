<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\InventoryBalance;
use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;

class InventoryDashboardController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function show(): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        return ApiResponse::success([
            'warehouses' => Warehouse::query()->where('company_id', $companyId)->where('status', 'active')->count(),
            'active_items' => InventoryItem::query()->where('company_id', $companyId)->where('status', 'active')->count(),
            'low_stock_items' => InventoryBalance::query()
                ->join('inventory_items', 'inventory_items.id', '=', 'inventory_balances.inventory_item_id')
                ->where('inventory_balances.company_id', $companyId)
                ->whereColumn('inventory_balances.available', '<', 'inventory_items.reorder_point')
                ->distinct('inventory_balances.inventory_item_id')->count('inventory_balances.inventory_item_id'),
            'expiring_lots' => InventoryLot::query()->where('company_id', $companyId)
                ->whereBetween('expires_at', [today(), today()->addDays(90)])->count(),
            'in_transit_transfers' => StockTransfer::query()->where('company_id', $companyId)->where('status', 'in_transit')->count(),
        ]);
    }
}
