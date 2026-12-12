<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Procurement\ApproveStockCountAction;
use App\Actions\Procurement\PostStockCountAdjustmentAction;
use App\Actions\Procurement\StartStockCountAction;
use App\Actions\Procurement\SubmitStockCountAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StartStockCountRequest;
use App\Http\Requests\Inventory\SubmitStockCountRequest;
use App\Http\Resources\Inventory\StockCountResource;
use App\Http\Responses\ApiResponse;
use App\Models\InventoryItem;
use App\Models\StockCount;
use App\Models\Warehouse;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockCountController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $counts = StockCount::query()->where('company_id', $this->tenantService->activeCompanyId())
            ->with('lines.inventoryItem')->latest()->paginate(min((int) $request->input('per_page', 15), 100));

        return ApiResponse::success(StockCountResource::collection($counts), ['pagination' => ['total' => $counts->total()]]);
    }

    public function store(StartStockCountRequest $request, StartStockCountAction $action): JsonResponse
    {
        return $this->start($request, $action);
    }

    public function start(StartStockCountRequest $request, StartStockCountAction $action): JsonResponse
    {
        $data = $request->validated();
        $warehouse = Warehouse::query()->where('company_id', $this->tenantService->activeCompanyId())->where('uuid', $data['warehouse_uuid'])->firstOrFail();
        if (isset($data['items'])) {
            $data['inventory_item_ids'] = InventoryItem::query()->where('company_id', $warehouse->company_id)
                ->whereIn('uuid', collect($data['items'])->pluck('item_uuid'))->pluck('id')->all();
        }
        unset($data['warehouse_uuid'], $data['items']);
        $count = $action->execute($warehouse, $data, $request->user());

        return ApiResponse::success(new StockCountResource($count), null, 201);
    }

    public function show(string $uuid): JsonResponse
    {
        return ApiResponse::success(new StockCountResource($this->find($uuid)->load('lines.inventoryItem')));
    }

    public function submit(SubmitStockCountRequest $request, string $uuid, SubmitStockCountAction $action): JsonResponse
    {
        $count = $this->find($uuid);
        $entries = collect($request->validated('lines'))->map(function (array $line) use ($count): array {
            $model = $count->lines()->where('uuid', $line['uuid'])->firstOrFail();

            return ['line_id' => $model->id, 'counted_quantity' => $line['counted_quantity'], 'notes' => $line['notes'] ?? null];
        })->all();

        return ApiResponse::success(new StockCountResource($action->execute($count, $entries, $request->user())));
    }

    public function approve(Request $request, string $uuid, ApproveStockCountAction $action): JsonResponse
    {
        return ApiResponse::success(new StockCountResource($action->execute($this->find($uuid), $request->user())));
    }

    public function post(Request $request, string $uuid, PostStockCountAdjustmentAction $action): JsonResponse
    {
        return ApiResponse::success(new StockCountResource($action->execute($this->find($uuid), $request->user())));
    }

    private function find(string $uuid): StockCount
    {
        return StockCount::query()->where('company_id', $this->tenantService->activeCompanyId())->where('uuid', $uuid)->firstOrFail();
    }
}
