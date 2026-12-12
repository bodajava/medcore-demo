<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Procurement\InspectGoodsReceiptAction;
use App\Actions\Procurement\PostGoodsReceiptAction;
use App\Actions\Procurement\ReceiveGoodsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\InspectGoodsReceiptRequest;
use App\Http\Requests\Procurement\ReceiveGoodsRequest;
use App\Http\Resources\Procurement\GoodsReceiptResource;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\Warehouse;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoodsReceiptController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $receipts = GoodsReceipt::query()->where('company_id', $this->tenantService->activeCompanyId())
            ->with('lines.inventoryItem')->latest()->paginate(min((int) $request->input('per_page', 15), 100));

        return ApiResponse::success(GoodsReceiptResource::collection($receipts), ['pagination' => ['total' => $receipts->total()]]);
    }

    public function store(ReceiveGoodsRequest $request, ReceiveGoodsAction $action): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $data = $request->validated();
        $order = PurchaseOrder::query()->where('company_id', $companyId)->where('uuid', $data['purchase_order_uuid'])->firstOrFail();
        $warehouse = Warehouse::query()->where('company_id', $companyId)->where('uuid', $data['warehouse_uuid'])->firstOrFail();
        $branch = Branch::query()->where('company_id', $companyId)->findOrFail($this->tenantService->activeBranchId());
        unset($data['purchase_order_uuid'], $data['warehouse_uuid']);
        foreach ($data['lines'] as $index => $line) {
            $data['lines'][$index]['purchase_order_line_id'] = $order->lines()->where('uuid', $line['po_line_uuid'])->firstOrFail()->id;
            unset($data['lines'][$index]['po_line_uuid']);
        }
        $receipt = $action->execute($order, $warehouse, $branch, $data, $request->user());

        return ApiResponse::success(new GoodsReceiptResource($receipt), null, 201);
    }

    public function show(string $uuid): JsonResponse
    {
        return ApiResponse::success(new GoodsReceiptResource($this->find($uuid)->load('lines.inventoryItem')));
    }

    public function inspect(InspectGoodsReceiptRequest $request, string $uuid, InspectGoodsReceiptAction $action): JsonResponse
    {
        $receipt = $this->find($uuid);
        $decisions = collect($request->validated('lines'))->map(function (array $line) use ($receipt): array {
            $model = $receipt->lines()->where('uuid', $line['uuid'])->firstOrFail();

            $accepted = $line['decision'] === 'accept' ? $model->received_quantity : '0';

            return [
                'line_id' => $model->id,
                'accepted_quantity' => $accepted,
                'rejected_quantity' => $line['decision'] === 'reject' ? $model->received_quantity : '0',
                'rejection_reason' => $line['notes'] ?? null,
            ];
        })->all();

        return ApiResponse::success(new GoodsReceiptResource($action->execute($receipt, $decisions, $request->user())));
    }

    public function post(Request $request, string $uuid, PostGoodsReceiptAction $action): JsonResponse
    {
        return ApiResponse::success(new GoodsReceiptResource($action->execute($this->find($uuid), $request->user())));
    }

    private function find(string $uuid): GoodsReceipt
    {
        return GoodsReceipt::query()->where('company_id', $this->tenantService->activeCompanyId())->where('uuid', $uuid)->firstOrFail();
    }
}
