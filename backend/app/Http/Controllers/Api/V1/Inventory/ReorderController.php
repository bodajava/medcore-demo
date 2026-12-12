<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Procurement\GenerateReorderSuggestionsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreReorderRuleRequest;
use App\Http\Resources\Inventory\ReorderRuleResource;
use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\InventoryItem;
use App\Models\ReorderRule;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReorderController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function indexRules(): JsonResponse
    {
        return ApiResponse::success(ReorderRuleResource::collection(ReorderRule::query()
            ->where('company_id', $this->tenantService->activeCompanyId())->with(['warehouse', 'inventoryItem', 'preferredSupplier'])->get()));
    }

    public function storeRule(StoreReorderRuleRequest $request): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $data = $request->validated();
        $warehouse = Warehouse::query()->where('company_id', $companyId)->where('uuid', $data['warehouse_uuid'])->firstOrFail();
        $item = InventoryItem::query()->where('company_id', $companyId)->where('uuid', $data['item_uuid'])->firstOrFail();
        $supplierId = empty($data['preferred_supplier_uuid']) ? null : Supplier::query()->where('company_id', $companyId)->where('uuid', $data['preferred_supplier_uuid'])->value('id');
        unset($data['warehouse_uuid'], $data['item_uuid'], $data['preferred_supplier_uuid']);
        $rule = ReorderRule::query()->updateOrCreate(
            ['company_id' => $companyId, 'warehouse_id' => $warehouse->id, 'inventory_item_id' => $item->id],
            $data + ['branch_id' => $warehouse->branch_id, 'preferred_supplier_id' => $supplierId],
        );

        return ApiResponse::success(new ReorderRuleResource($rule->load(['warehouse', 'inventoryItem', 'preferredSupplier'])), null, 201);
    }

    public function suggestions(Request $request, GenerateReorderSuggestionsAction $action): JsonResponse
    {
        $company = Company::query()->findOrFail($this->tenantService->activeCompanyId());
        $warehouseId = null;
        if ($request->filled('warehouse_uuid')) {
            $warehouseId = Warehouse::query()->where('company_id', $company->id)->where('uuid', $request->string('warehouse_uuid'))->value('id');
        }

        return ApiResponse::success($action->execute($company, $warehouseId, $request->user()));
    }
}
