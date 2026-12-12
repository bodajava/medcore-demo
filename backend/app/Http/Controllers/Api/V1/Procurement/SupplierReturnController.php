<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Actions\Procurement\ApproveSupplierReturnAction;
use App\Actions\Procurement\CloseSupplierReturnAction;
use App\Actions\Procurement\CreateSupplierReturnAction;
use App\Actions\Procurement\PostSupplierReturnAction;
use App\Actions\Procurement\ShipSupplierReturnAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreSupplierReturnRequest;
use App\Http\Resources\Inventory\SupplierReturnResource;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Models\Company;
use App\Models\GoodsReceipt;
use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\SupplierReturn;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierReturnController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $returns = SupplierReturn::query()->where('company_id', $this->tenantService->activeCompanyId())
            ->with('lines.inventoryItem')->latest()->paginate(min((int) $request->input('per_page', 15), 100));

        return ApiResponse::success(SupplierReturnResource::collection($returns), ['pagination' => ['total' => $returns->total()]]);
    }

    public function store(StoreSupplierReturnRequest $request, CreateSupplierReturnAction $action): JsonResponse
    {
        $company = Company::query()->findOrFail($this->tenantService->activeCompanyId());
        $data = $request->validated();
        $receipt = GoodsReceipt::query()->where('company_id', $company->id)->where('uuid', $data['goods_receipt_uuid'])->firstOrFail();
        $data['goods_receipt_id'] = $receipt->id;
        unset($data['goods_receipt_uuid']);
        foreach ($data['lines'] as $index => $line) {
            $item = InventoryItem::query()->where('company_id', $company->id)->where('uuid', $line['item_uuid'])->firstOrFail();
            $data['lines'][$index]['inventory_item_id'] = $item->id;
            if (! empty($line['lot_uuid'])) {
                $data['lines'][$index]['inventory_lot_id'] = InventoryLot::query()->where('company_id', $company->id)
                    ->where('inventory_item_id', $item->id)->where('uuid', $line['lot_uuid'])->value('id');
            }
            unset($data['lines'][$index]['item_uuid'], $data['lines'][$index]['lot_uuid'], $data['lines'][$index]['unit_cost']);
        }
        $branch = Branch::query()->where('company_id', $company->id)->findOrFail($receipt->branch_id);
        $return = $action->execute($receipt->supplier, $receipt->warehouse, $branch, $company, $data, $request->user());

        return ApiResponse::success(new SupplierReturnResource($return), null, 201);
    }

    public function show(string $uuid): JsonResponse
    {
        return ApiResponse::success(new SupplierReturnResource($this->find($uuid)->load('lines.inventoryItem')));
    }

    public function approve(Request $request, string $uuid, ApproveSupplierReturnAction $action): JsonResponse
    {
        return ApiResponse::success(new SupplierReturnResource($action->execute($this->find($uuid), $request->user())));
    }

    public function ship(Request $request, string $uuid, ShipSupplierReturnAction $action): JsonResponse
    {
        return ApiResponse::success(new SupplierReturnResource($action->execute($this->find($uuid), $request->user())));
    }

    public function credit(Request $request, string $uuid, PostSupplierReturnAction $action): JsonResponse
    {
        return ApiResponse::success(new SupplierReturnResource($action->execute($this->find($uuid), $request->user())));
    }

    public function close(Request $request, string $uuid, CloseSupplierReturnAction $action): JsonResponse
    {
        return ApiResponse::success(new SupplierReturnResource($action->execute($this->find($uuid), $request->user())));
    }

    private function find(string $uuid): SupplierReturn
    {
        return SupplierReturn::query()->where('company_id', $this->tenantService->activeCompanyId())->where('uuid', $uuid)->firstOrFail();
    }
}
