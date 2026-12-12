<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreInventoryItemRequest;
use App\Http\Requests\Inventory\UpdateInventoryItemRequest;
use App\Http\Resources\Inventory\InventoryItemResource;
use App\Http\Resources\Inventory\InventoryLotResource;
use App\Http\Resources\Inventory\InventoryMovementResource;
use App\Http\Responses\ApiResponse;
use App\Models\InventoryItem;
use App\Models\Medication;
use App\Models\Supplier;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryItemController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $query = InventoryItem::query()->where('company_id', $this->tenantService->activeCompanyId());
        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
        }
        $items = $query->latest()->paginate(min((int) $request->input('per_page', 15), 100));

        return ApiResponse::success(InventoryItemResource::collection($items), ['pagination' => [
            'total' => $items->total(),
            'per_page' => $items->perPage(),
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
        ]]);
    }

    public function store(StoreInventoryItemRequest $request): JsonResponse
    {
        $item = InventoryItem::query()->create($this->normalize($request->validated()) + ['company_id' => $this->tenantService->activeCompanyId()]);

        return ApiResponse::success(new InventoryItemResource($item), null, 201);
    }

    public function show(string $uuid): JsonResponse
    {
        return ApiResponse::success(new InventoryItemResource($this->find($uuid)));
    }

    public function update(UpdateInventoryItemRequest $request, string $uuid): JsonResponse
    {
        $item = $this->find($uuid);
        $item->update($this->normalize($request->validated()));

        return ApiResponse::success(new InventoryItemResource($item->fresh()));
    }

    public function availability(string $uuid): JsonResponse
    {
        $item = $this->find($uuid);

        return ApiResponse::success($item->balances()->with('warehouse')->get()->map(fn ($balance) => [
            'warehouse_uuid' => $balance->warehouse->uuid,
            'on_hand' => $balance->on_hand,
            'available' => $balance->available,
            'reserved' => $balance->reserved,
            'quarantined' => $balance->quarantined,
            'in_transit' => $balance->in_transit,
        ]));
    }

    public function movements(string $uuid): JsonResponse
    {
        $item = $this->find($uuid);

        return ApiResponse::success(InventoryMovementResource::collection($item->movements()->latest('occurred_at')->limit(200)->get()));
    }

    public function lots(string $uuid): JsonResponse
    {
        return ApiResponse::success(InventoryLotResource::collection($this->find($uuid)->lots()->latest()->get()));
    }

    private function find(string $uuid): InventoryItem
    {
        return InventoryItem::query()->where('company_id', $this->tenantService->activeCompanyId())->where('uuid', $uuid)->firstOrFail();
    }

    private function normalize(array $data): array
    {
        $companyId = $this->tenantService->activeCompanyId();
        if (array_key_exists('preferred_supplier_uuid', $data)) {
            $data['preferred_supplier_id'] = $data['preferred_supplier_uuid'] === null ? null
                : Supplier::query()->where('company_id', $companyId)->where('uuid', $data['preferred_supplier_uuid'])->value('id');
            unset($data['preferred_supplier_uuid']);
        }
        if (array_key_exists('medication_uuid', $data)) {
            $data['medication_id'] = $data['medication_uuid'] === null ? null
                : Medication::query()->where('company_id', $companyId)->where('uuid', $data['medication_uuid'])->value('id');
            unset($data['medication_uuid']);
        }

        return $data;
    }
}
