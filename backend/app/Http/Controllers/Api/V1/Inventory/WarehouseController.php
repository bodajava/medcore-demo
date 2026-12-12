<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreWarehouseRequest;
use App\Http\Requests\Inventory\UpdateWarehouseRequest;
use App\Http\Resources\Inventory\WarehouseLocationResource;
use App\Http\Resources\Inventory\WarehouseResource;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WarehouseController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $query = Warehouse::query()->where('company_id', $this->tenantService->activeCompanyId());

        if ($request->has('branch_id')) {
            $query->where('branch_id', $request->query('branch_id'));
        }

        $warehouses = $query->latest()->paginate($request->query('per_page', 15));

        return ApiResponse::success(WarehouseResource::collection($warehouses));
    }

    public function store(StoreWarehouseRequest $request): JsonResponse
    {
        $data = $this->normalizeWarehouseData($request->validated());
        $data['uuid'] = (string) Str::uuid();
        $data['company_id'] = $this->tenantService->activeCompanyId();

        $warehouse = Warehouse::create($data);

        return ApiResponse::success(new WarehouseResource($warehouse), null, 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $warehouse = $this->findWarehouse($uuid);

        return ApiResponse::success(new WarehouseResource($warehouse));
    }

    public function update(UpdateWarehouseRequest $request, string $uuid): JsonResponse
    {
        $warehouse = $this->findWarehouse($uuid);
        $warehouse->update($this->normalizeWarehouseData($request->validated()));

        return ApiResponse::success(new WarehouseResource($warehouse));
    }

    public function locations(string $uuid): JsonResponse
    {
        $warehouse = $this->findWarehouse($uuid);
        $locations = $warehouse->locations()->get();

        return ApiResponse::success(WarehouseLocationResource::collection($locations));
    }

    public function storeLocation(Request $request, string $uuid): JsonResponse
    {
        $warehouse = $this->findWarehouse($uuid);

        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'zone' => 'nullable|string|max:50',
            'aisle' => 'nullable|string|max:50',
            'rack' => 'nullable|string|max:50',
            'shelf' => 'nullable|string|max:50',
            'bin' => 'nullable|string|max:50',
        ]);

        $validated['uuid'] = (string) Str::uuid();
        $validated['warehouse_id'] = $warehouse->id;
        $validated['status'] = 'active';

        $location = WarehouseLocation::create($validated);

        return ApiResponse::success(new WarehouseLocationResource($location), null, 201);
    }

    private function findWarehouse(string $uuid): Warehouse
    {
        return Warehouse::query()
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    private function normalizeWarehouseData(array $data): array
    {
        if (array_key_exists('branch_uuid', $data)) {
            $data['branch_id'] = $data['branch_uuid'] === null
                ? null
                : Branch::query()
                    ->where('company_id', $this->tenantService->activeCompanyId())
                    ->where('uuid', $data['branch_uuid'])
                    ->value('id');
            unset($data['branch_uuid']);
        }

        return $data;
    }
}
