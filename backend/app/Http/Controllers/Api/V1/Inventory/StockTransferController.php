<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Procurement\ApproveStockTransferAction;
use App\Actions\Procurement\CancelStockTransferAction;
use App\Actions\Procurement\ReceiveStockTransferAction;
use App\Actions\Procurement\ShipStockTransferAction;
use App\Actions\Procurement\TransferStockAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ReceiveStockTransferRequest;
use App\Http\Requests\Inventory\StoreStockTransferRequest;
use App\Http\Resources\Inventory\StockTransferResource;
use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockTransferController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $transfers = StockTransfer::query()->where('company_id', $this->tenantService->activeCompanyId())
            ->with('lines.inventoryItem')->latest()->paginate(min((int) $request->input('per_page', 15), 100));

        return ApiResponse::success(StockTransferResource::collection($transfers), ['pagination' => ['total' => $transfers->total()]]);
    }

    public function store(StoreStockTransferRequest $request, TransferStockAction $action): JsonResponse
    {
        $company = Company::query()->findOrFail($this->tenantService->activeCompanyId());
        $data = $request->validated();
        $source = Warehouse::query()->where('company_id', $company->id)->where('uuid', $data['source_warehouse_uuid'])->firstOrFail();
        $destination = Warehouse::query()->where('company_id', $company->id)->where('uuid', $data['destination_warehouse_uuid'])->firstOrFail();
        unset($data['source_warehouse_uuid'], $data['destination_warehouse_uuid']);
        foreach ($data['lines'] as $index => $line) {
            $item = InventoryItem::query()->where('company_id', $company->id)->where('uuid', $line['item_uuid'])->firstOrFail();
            $data['lines'][$index]['inventory_item_id'] = $item->id;
            $data['lines'][$index]['requested_quantity'] = $line['quantity'];
            if (! empty($line['lot_uuid'])) {
                $data['lines'][$index]['inventory_lot_id'] = InventoryLot::query()
                    ->where('company_id', $company->id)->where('inventory_item_id', $item->id)
                    ->where('uuid', $line['lot_uuid'])->value('id');
            }
            unset($data['lines'][$index]['item_uuid'], $data['lines'][$index]['quantity'], $data['lines'][$index]['lot_uuid']);
        }
        $transfer = $action->execute($source, $destination, $company, $data, $request->user());

        return ApiResponse::success(new StockTransferResource($transfer), null, 201);
    }

    public function show(string $uuid): JsonResponse
    {
        return ApiResponse::success(new StockTransferResource($this->find($uuid)->load('lines.inventoryItem')));
    }

    public function approve(Request $request, string $uuid, ApproveStockTransferAction $action): JsonResponse
    {
        return ApiResponse::success(new StockTransferResource($action->execute($this->find($uuid), $request->user())));
    }

    public function ship(Request $request, string $uuid, ShipStockTransferAction $action): JsonResponse
    {
        return ApiResponse::success(new StockTransferResource($action->execute($this->find($uuid), $request->user())));
    }

    public function receive(ReceiveStockTransferRequest $request, string $uuid, ReceiveStockTransferAction $action): JsonResponse
    {
        $transfer = $this->find($uuid);
        $receipts = collect($request->validated('lines') ?? [])->map(function (array $line) use ($transfer): array {
            $model = $transfer->lines()->where('uuid', $line['uuid'])->firstOrFail();

            return ['line_id' => $model->id, 'received_quantity' => $line['received_quantity']];
        })->all();
        if ($receipts === []) {
            $receipts = $transfer->lines()->get()->map(fn ($line): array => [
                'line_id' => $line->id, 'received_quantity' => $line->shipped_quantity,
            ])->all();
        }

        return ApiResponse::success(new StockTransferResource($action->execute($transfer, $receipts, $request->user())));
    }

    public function cancel(Request $request, string $uuid, CancelStockTransferAction $action): JsonResponse
    {
        return ApiResponse::success(new StockTransferResource($action->execute($this->find($uuid), $request->user())));
    }

    private function find(string $uuid): StockTransfer
    {
        return StockTransfer::query()->where('company_id', $this->tenantService->activeCompanyId())->where('uuid', $uuid)->firstOrFail();
    }
}
