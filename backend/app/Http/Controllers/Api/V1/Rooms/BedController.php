<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Rooms;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BedResource;
use App\Http\Responses\ApiResponse;
use App\Models\Bed;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BedController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Bed::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $query = Bed::where('company_id', $companyId)->with(['room', 'ward', 'currentAdmission.patient']);

        if ($branchId !== null) {
            $query->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId));
        }

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('room_id')) {
            $query->where('room_id', $request->query('room_id'));
        }

        $beds = $query->orderBy('code')->get();

        return ApiResponse::success(BedResource::collection($beds));
    }
}
