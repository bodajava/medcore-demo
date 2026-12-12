<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Actions\Procurement\ApprovePurchaseRequisitionAction;
use App\Actions\Procurement\ConvertRequisitionToPurchaseOrderAction;
use App\Actions\Procurement\CreatePurchaseRequisitionAction;
use App\Actions\Procurement\SubmitPurchaseRequisitionAction;
use App\Enums\RequisitionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\ApprovePurchaseRequisitionRequest;
use App\Http\Requests\Procurement\ConvertPurchaseRequisitionRequest;
use App\Http\Requests\Procurement\StorePurchaseRequisitionRequest;
use App\Http\Resources\Procurement\PurchaseOrderResource;
use App\Http\Resources\Procurement\PurchaseRequisitionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Models\Company;
use App\Models\InventoryItem;
use App\Models\PurchaseRequisition;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseRequisitionController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $query = PurchaseRequisition::query()
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->with('lines.inventoryItem');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $items = $query->latest()->paginate(min((int) $request->input('per_page', 15), 100));

        return ApiResponse::success(PurchaseRequisitionResource::collection($items), ['pagination' => [
            'total' => $items->total(), 'per_page' => $items->perPage(),
            'current_page' => $items->currentPage(), 'last_page' => $items->lastPage(),
        ]]);
    }

    public function store(StorePurchaseRequisitionRequest $request, CreatePurchaseRequisitionAction $action): JsonResponse
    {
        $company = $this->company();
        $branch = $this->branch();
        $data = $request->validated();
        $warehouse = Warehouse::query()->where('company_id', $company->id)->where('uuid', $data['warehouse_uuid'])->firstOrFail();
        $data['warehouse_id'] = $warehouse->id;
        unset($data['warehouse_uuid']);

        foreach ($data['lines'] as $index => $line) {
            $item = InventoryItem::query()->where('company_id', $company->id)->where('uuid', $line['item_uuid'])->firstOrFail();
            $data['lines'][$index]['inventory_item_id'] = $item->id;
            $data['lines'][$index]['requested_quantity'] = $line['quantity'];
            $data['lines'][$index]['unit'] = $item->base_unit;
            unset($data['lines'][$index]['item_uuid'], $data['lines'][$index]['quantity']);
        }

        $requisition = $action->execute($company, $branch, $data, $request->user());

        return ApiResponse::success(new PurchaseRequisitionResource($requisition), null, 201);
    }

    public function show(string $uuid): JsonResponse
    {
        return ApiResponse::success(new PurchaseRequisitionResource($this->find($uuid)->load('lines.inventoryItem')));
    }

    public function update(StorePurchaseRequisitionRequest $request, string $uuid): JsonResponse
    {
        $requisition = $this->find($uuid);
        abort_unless($requisition->status === RequisitionStatus::Draft, 409, 'Only draft requisitions can be updated.');
        $requisition->update($request->safe()->except('lines', 'warehouse_uuid'));

        return ApiResponse::success(new PurchaseRequisitionResource($requisition->fresh('lines.inventoryItem')));
    }

    public function submit(Request $request, string $uuid, SubmitPurchaseRequisitionAction $action): JsonResponse
    {
        return ApiResponse::success(new PurchaseRequisitionResource($action->execute($this->find($uuid), $request->user())));
    }

    public function approve(ApprovePurchaseRequisitionRequest $request, string $uuid, ApprovePurchaseRequisitionAction $action): JsonResponse
    {
        $requisition = $this->find($uuid)->load('lines');
        $data = $request->validated();
        $decisions = [];
        foreach ($requisition->lines as $line) {
            $input = collect($data['lines'] ?? [])->firstWhere('uuid', $line->uuid);
            $decisions[] = [
                'line_id' => $line->id,
                'approved_quantity' => ($data['decision'] ?? 'approved') === 'rejected'
                    ? 0
                    : ($input['approved_quantity'] ?? $line->requested_quantity),
            ];
        }

        $result = $action->execute($requisition, $decisions, $request->user(), $data['reason'] ?? null);

        return ApiResponse::success(new PurchaseRequisitionResource($result->load('lines.inventoryItem')));
    }

    public function reject(ApprovePurchaseRequisitionRequest $request, string $uuid, ApprovePurchaseRequisitionAction $action): JsonResponse
    {
        $request->merge(['decision' => 'rejected']);

        return $this->approve($request, $uuid, $action);
    }

    public function convertToPurchaseOrder(ConvertPurchaseRequisitionRequest $request, string $uuid, ConvertRequisitionToPurchaseOrderAction $action): JsonResponse
    {
        $company = $this->company();
        $data = $request->validated();
        $supplier = Supplier::query()->where('company_id', $company->id)->where('uuid', $data['supplier_uuid'])->firstOrFail();
        $data['supplier_id'] = $supplier->id;
        if (! empty($data['warehouse_uuid'])) {
            $data['warehouse_id'] = Warehouse::query()->where('company_id', $company->id)->where('uuid', $data['warehouse_uuid'])->value('id');
        }
        if (isset($data['line_uuids'])) {
            $data['line_ids'] = $this->find($uuid)->lines()->whereIn('uuid', $data['line_uuids'])->pluck('id')->all();
        }
        unset($data['supplier_uuid'], $data['warehouse_uuid'], $data['line_uuids']);
        $order = $action->execute($this->find($uuid), $supplier, $this->branch(), $data, $company, $request->user());

        return ApiResponse::success(new PurchaseOrderResource($order), null, 201);
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $requisition = $this->find($uuid);
        abort_unless(in_array($requisition->status, [RequisitionStatus::Draft, RequisitionStatus::Submitted], true), 409);
        $requisition->update(['status' => RequisitionStatus::Cancelled->value]);

        return ApiResponse::success(new PurchaseRequisitionResource($requisition->fresh()));
    }

    private function find(string $uuid): PurchaseRequisition
    {
        return PurchaseRequisition::query()->where('company_id', $this->tenantService->activeCompanyId())->where('uuid', $uuid)->firstOrFail();
    }

    private function company(): Company
    {
        return Company::query()->findOrFail($this->tenantService->activeCompanyId());
    }

    private function branch(): Branch
    {
        return Branch::query()->where('company_id', $this->tenantService->activeCompanyId())->findOrFail($this->tenantService->activeBranchId());
    }
}
