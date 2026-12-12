<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admissions;

use App\Actions\Admissions\AdmitPatientAction;
use App\Actions\Admissions\AssignBedAction;
use App\Actions\Admissions\DischargePatientAction;
use App\Actions\Admissions\TransferPatientAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\AssignBedRequest;
use App\Http\Requests\V1\StoreAdmissionRequest;
use App\Http\Resources\V1\AdmissionResource;
use App\Http\Resources\V1\BedAssignmentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\Patient;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdmissionController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Admission::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $query = Admission::where('company_id', $companyId)
            ->with(['patient', 'attendingDoctor', 'activeBedAssignment.bed.room.ward']);

        if ($branchId !== null) {
            $query->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId));
        }

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('patient_id')) {
            $query->where('patient_id', $request->query('patient_id'));
        }

        $admissions = $query->orderByDesc('created_at')->get();

        return ApiResponse::success(AdmissionResource::collection($admissions));
    }

    public function store(StoreAdmissionRequest $request, AdmitPatientAction $action): JsonResponse
    {
        $this->authorize('create', Admission::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $patient = Patient::where('company_id', $companyId)->findOrFail($request->validated('patient_id'));

        $admission = $action->execute(
            $patient,
            $request->user(),
            $companyId,
            $branchId,
            $request->validated()
        );

        return ApiResponse::success(new AdmissionResource($admission), null, 201);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $admission = Admission::where('company_id', $companyId)
            ->where('uuid', $uuid)
            ->with(['patient', 'attendingDoctor', 'activeBedAssignment.bed.room.ward', 'vitals.recorder', 'nursingNotes.author', 'carePlans.creator'])
            ->firstOrFail();

        $this->authorize('view', $admission);

        return ApiResponse::success(new AdmissionResource($admission));
    }

    public function assignBed(AssignBedRequest $request, string $uuid, AssignBedAction $action): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $admission = Admission::where('company_id', $companyId)->where('uuid', $uuid)->firstOrFail();
        $this->authorize('update', $admission);

        $bed = Bed::where('company_id', $companyId)->findOrFail($request->validated('bed_id'));

        $assignment = $action->execute(
            $admission,
            $bed,
            $request->user(),
            $companyId,
            $branchId,
            $request->validated('reason')
        );

        return ApiResponse::success(new BedAssignmentResource($assignment->load('bed')));
    }

    public function transfer(AssignBedRequest $request, string $uuid, TransferPatientAction $action): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $admission = Admission::where('company_id', $companyId)->where('uuid', $uuid)->firstOrFail();
        $this->authorize('update', $admission);

        $newBed = Bed::where('company_id', $companyId)->findOrFail($request->validated('bed_id'));

        $assignment = $action->execute(
            $admission,
            $newBed,
            $request->user(),
            $companyId,
            $branchId,
            $request->validated('reason')
        );

        return ApiResponse::success(new BedAssignmentResource($assignment->load('bed')));
    }

    public function discharge(Request $request, string $uuid, DischargePatientAction $action): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        $admission = Admission::where('company_id', $companyId)->where('uuid', $uuid)->firstOrFail();
        $this->authorize('update', $admission);

        $discharged = $action->execute(
            $admission,
            $request->user(),
            $companyId,
            $request->input('notes')
        );

        return ApiResponse::success(new AdmissionResource($discharged));
    }
}
