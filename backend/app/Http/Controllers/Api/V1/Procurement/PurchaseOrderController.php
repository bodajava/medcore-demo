<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Actions\Procurement\AcknowledgePurchaseOrderAction;
use App\Actions\Procurement\ApprovePurchaseOrderAction;
use App\Actions\Procurement\CancelPurchaseOrderAction;
use App\Actions\Procurement\ConvertRequisitionToPurchaseOrderAction;
use App\Actions\Procurement\SendPurchaseOrderAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\StorePurchaseOrderRequest;
use App\Http\Resources\Procurement\PurchaseOrderResource;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $query = PurchaseOrder::query()->where('company_id', $this->tenantService->activeCompanyId())->with(['supplier', 'lines.inventoryItem']);
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        $orders = $query->latest()->paginate(min((int) $request->input('per_page', 15), 100));

        return ApiResponse::success(PurchaseOrderResource::collection($orders), ['pagination' => [
            'total' => $orders->total(), 'per_page' => $orders->perPage(),
            'current_page' => $orders->currentPage(), 'last_page' => $orders->lastPage(),
        ]]);
    }

    public function store(StorePurchaseOrderRequest $request, ConvertRequisitionToPurchaseOrderAction $action): JsonResponse
    {
        $company = Company::query()->findOrFail($this->tenantService->activeCompanyId());
        $branch = Branch::query()->where('company_id', $company->id)->findOrFail($this->tenantService->activeBranchId());
        $data = $request->validated();
        $requisition = PurchaseRequisition::query()->where('company_id', $company->id)->where('uuid', $data['requisition_uuid'])->firstOrFail();
        $supplier = Supplier::query()->where('company_id', $company->id)->where('uuid', $data['supplier_uuid'])->firstOrFail();
        $data['supplier_id'] = $supplier->id;
        $data['warehouse_id'] = Warehouse::query()->where('company_id', $company->id)->where('uuid', $data['warehouse_uuid'])->value('id');
        unset($data['requisition_uuid'], $data['supplier_uuid'], $data['warehouse_uuid']);
        $order = $action->execute($requisition, $supplier, $branch, $data, $company, $request->user());

        return ApiResponse::success(new PurchaseOrderResource($order), null, 201);
    }

    public function show(string $uuid): JsonResponse
    {
        return ApiResponse::success(new PurchaseOrderResource($this->find($uuid)->load(['supplier', 'lines.inventoryItem'])));
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $order = $this->find($uuid);
        $validated = $request->validate(['expected_delivery_at' => ['nullable', 'date'], 'notes' => ['nullable', 'string']]);
        $order->update($validated);

        return ApiResponse::success(new PurchaseOrderResource($order->fresh(['supplier', 'lines.inventoryItem'])));
    }

    public function approve(Request $request, string $uuid, ApprovePurchaseOrderAction $action): JsonResponse
    {
        return ApiResponse::success(new PurchaseOrderResource($action->execute($this->find($uuid), $request->user())));
    }

    public function send(Request $request, string $uuid, SendPurchaseOrderAction $action): JsonResponse
    {
        return ApiResponse::success(new PurchaseOrderResource($action->execute($this->find($uuid), $request->user())));
    }

    public function acknowledge(Request $request, string $uuid, AcknowledgePurchaseOrderAction $action): JsonResponse
    {
        return ApiResponse::success(new PurchaseOrderResource($action->execute($this->find($uuid), $request->user())));
    }

    public function cancel(Request $request, string $uuid, CancelPurchaseOrderAction $action): JsonResponse
    {
        return ApiResponse::success(new PurchaseOrderResource($action->execute($this->find($uuid), $request->user())));
    }

    private function find(string $uuid): PurchaseOrder
    {
        return PurchaseOrder::query()->where('company_id', $this->tenantService->activeCompanyId())->where('uuid', $uuid)->firstOrFail();
    }
}
