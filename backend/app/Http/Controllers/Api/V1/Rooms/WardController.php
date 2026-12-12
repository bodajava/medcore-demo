<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Rooms;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreWardRequest;
use App\Http\Resources\V1\WardResource;
use App\Http\Responses\ApiResponse;
use App\Models\Ward;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WardController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Ward::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $query = Ward::where('company_id', $companyId)->withCount('rooms');

        if ($branchId !== null) {
            $query->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId));
        }

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        $wards = $query->orderBy('name')->get();

        return ApiResponse::success(WardResource::collection($wards));
    }

    public function store(StoreWardRequest $request): JsonResponse
    {
        $this->authorize('create', Ward::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $ward = Ward::create([
            ...$request->validated(),
            'company_id' => $companyId,
            'branch_id' => $branchId,
        ]);

        return ApiResponse::success(new WardResource($ward), null, 201);
    }
}
