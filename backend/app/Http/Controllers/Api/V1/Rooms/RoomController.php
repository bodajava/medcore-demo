<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Rooms;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreRoomRequest;
use App\Http\Resources\V1\RoomResource;
use App\Http\Responses\ApiResponse;
use App\Models\Room;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Room::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $query = Room::where('company_id', $companyId)->with(['ward', 'beds.currentAdmission.patient']);

        if ($branchId !== null) {
            $query->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId));
        }

        if ($request->has('ward_id')) {
            $query->where('ward_id', $request->query('ward_id'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('room_type')) {
            $query->where('room_type', $request->query('room_type'));
        }

        $rooms = $query->orderBy('code')->get();

        return ApiResponse::success(RoomResource::collection($rooms));
    }

    public function store(StoreRoomRequest $request): JsonResponse
    {
        $this->authorize('create', Room::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $room = Room::create([
            ...$request->validated(),
            'company_id' => $companyId,
            'branch_id' => $branchId,
        ]);

        return ApiResponse::success(new RoomResource($room->load('ward')), null, 201);
    }
}
