<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Maintenance;

use App\Actions\Maintenance\CompleteMaintenanceAction;
use App\Actions\Maintenance\CreateMaintenanceRequestAction;
use App\Actions\Maintenance\StartMaintenanceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreMaintenanceRequest;
use App\Http\Resources\V1\RoomMaintenanceRequestResource;
use App\Http\Responses\ApiResponse;
use App\Models\RoomMaintenanceRequest;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaintenanceController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', RoomMaintenanceRequest::class);

        $companyId = $this->tenantService->activeCompanyId();
        $query = RoomMaintenanceRequest::where('company_id', $companyId)->with(['room', 'bed', 'requester', 'assignee']);

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        $requests = $query->orderByDesc('requested_at')->get();

        return ApiResponse::success(RoomMaintenanceRequestResource::collection($requests));
    }

    public function store(StoreMaintenanceRequest $request, CreateMaintenanceRequestAction $action): JsonResponse
    {
        $this->authorize('create', RoomMaintenanceRequest::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $maintReq = $action->execute(
            $request->user(),
            $companyId,
            $branchId,
            $request->validated()
        );

        return ApiResponse::success(new RoomMaintenanceRequestResource($maintReq->load(['room', 'bed', 'requester'])), null, 201);
    }

    public function start(Request $request, string $uuid, StartMaintenanceAction $action): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $maintReq = RoomMaintenanceRequest::where('company_id', $companyId)->where('uuid', $uuid)->firstOrFail();

        $started = $action->execute($maintReq, $request->user(), $companyId);

        return ApiResponse::success(new RoomMaintenanceRequestResource($started->load(['room', 'bed', 'requester', 'assignee'])));
    }

    public function complete(Request $request, string $uuid, CompleteMaintenanceAction $action): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $maintReq = RoomMaintenanceRequest::where('company_id', $companyId)->where('uuid', $uuid)->firstOrFail();

        $completed = $action->execute(
            $maintReq,
            $request->user(),
            $companyId,
            $request->input('completion_notes')
        );

        return ApiResponse::success(new RoomMaintenanceRequestResource($completed->load(['room', 'bed', 'requester', 'assignee'])));
    }
}
