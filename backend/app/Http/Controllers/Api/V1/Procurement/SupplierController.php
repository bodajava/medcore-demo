<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Actions\Procurement\CreateSupplierAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\StoreSupplierRequest;
use App\Http\Requests\Procurement\UpdateSupplierRequest;
use App\Http\Resources\Procurement\SupplierResource;
use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\Supplier;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $query = Supplier::query()->where('company_id', $this->tenantService->activeCompanyId());

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->latest()->paginate($request->query('per_page', 15));

        return ApiResponse::success(SupplierResource::collection($suppliers), ['pagination' => [
            'total' => $suppliers->total(),
            'per_page' => $suppliers->perPage(),
            'current_page' => $suppliers->currentPage(),
            'last_page' => $suppliers->lastPage(),
        ]]);
    }

    public function store(StoreSupplierRequest $request, CreateSupplierAction $action): JsonResponse
    {
        $company = Company::query()->where('id', $this->tenantService->activeCompanyId())->firstOrFail();
        $supplier = $action->execute($company, $request->validated(), $request->user());

        return ApiResponse::success(new SupplierResource($supplier), null, 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $supplier = $this->findSupplier($uuid);

        return ApiResponse::success(new SupplierResource($supplier));
    }

    public function update(UpdateSupplierRequest $request, string $uuid): JsonResponse
    {
        $supplier = $this->findSupplier($uuid);
        $supplier->update($request->validated());

        return ApiResponse::success(new SupplierResource($supplier));
    }

    private function findSupplier(string $uuid): Supplier
    {
        return Supplier::query()
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->where('uuid', $uuid)
            ->firstOrFail();
    }
}
