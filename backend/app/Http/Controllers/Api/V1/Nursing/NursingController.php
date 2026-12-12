<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Nursing;

use App\Actions\Nursing\CompleteCarePlanAction;
use App\Actions\Nursing\CreateCarePlanAction;
use App\Actions\Nursing\CreateNursingNoteAction;
use App\Actions\Nursing\RecordVitalsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreCarePlanRequest;
use App\Http\Requests\V1\StoreNursingNoteRequest;
use App\Http\Requests\V1\StoreVitalsRequest;
use App\Http\Resources\V1\CarePlanResource;
use App\Http\Resources\V1\NursingNoteResource;
use App\Http\Resources\V1\NursingVitalResource;
use App\Http\Responses\ApiResponse;
use App\Models\Admission;
use App\Models\CarePlan;
use App\Models\NursingNote;
use App\Models\NursingVital;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NursingController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function indexVitals(Request $request, string $admissionUuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $admission = Admission::where('company_id', $companyId)->where('uuid', $admissionUuid)->firstOrFail();
        $this->authorize('view', $admission);

        $vitals = NursingVital::where('admission_id', $admission->id)
            ->with('recorder')
            ->orderByDesc('recorded_at')
            ->get();

        return ApiResponse::success(NursingVitalResource::collection($vitals));
    }

    public function storeVitals(StoreVitalsRequest $request, string $admissionUuid, RecordVitalsAction $action): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $admission = Admission::where('company_id', $companyId)->where('uuid', $admissionUuid)->firstOrFail();
        $this->authorize('update', $admission);

        $vital = $action->execute(
            $admission,
            $request->user(),
            $companyId,
            $branchId,
            $request->validated()
        );

        return ApiResponse::success(new NursingVitalResource($vital->load('recorder')), null, 201);
    }

    public function indexNotes(Request $request, string $admissionUuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $admission = Admission::where('company_id', $companyId)->where('uuid', $admissionUuid)->firstOrFail();
        $this->authorize('view', $admission);

        $notes = NursingNote::where('admission_id', $admission->id)
            ->with('author')
            ->orderByDesc('recorded_at')
            ->get();

        return ApiResponse::success(NursingNoteResource::collection($notes));
    }

    public function storeNote(StoreNursingNoteRequest $request, string $admissionUuid, CreateNursingNoteAction $action): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $admission = Admission::where('company_id', $companyId)->where('uuid', $admissionUuid)->firstOrFail();
        $this->authorize('update', $admission);

        $note = $action->execute(
            $admission,
            $request->user(),
            $companyId,
            $branchId,
            $request->validated('note_type'),
            $request->validated('content'),
            $request->validated('recorded_at') ? new \DateTimeImmutable($request->validated('recorded_at')) : null
        );

        return ApiResponse::success(new NursingNoteResource($note->load('author')), null, 201);
    }

    public function indexCarePlans(Request $request, string $admissionUuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $admission = Admission::where('company_id', $companyId)->where('uuid', $admissionUuid)->firstOrFail();
        $this->authorize('view', $admission);

        $plans = CarePlan::where('admission_id', $admission->id)
            ->with('creator')
            ->orderByDesc('created_at')
            ->get();

        return ApiResponse::success(CarePlanResource::collection($plans));
    }

    public function storeCarePlan(StoreCarePlanRequest $request, string $admissionUuid, CreateCarePlanAction $action): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $admission = Admission::where('company_id', $companyId)->where('uuid', $admissionUuid)->firstOrFail();
        $this->authorize('update', $admission);

        $plan = $action->execute(
            $admission,
            $request->user(),
            $companyId,
            $branchId,
            $request->validated()
        );

        return ApiResponse::success(new CarePlanResource($plan->load('creator')), null, 201);
    }

    public function completeCarePlan(Request $request, string $carePlanUuid, CompleteCarePlanAction $action): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $plan = CarePlan::where('company_id', $companyId)->where('uuid', $carePlanUuid)->firstOrFail();

        $completed = $action->execute($plan, $request->user(), $companyId);

        return ApiResponse::success(new CarePlanResource($completed->load('creator')));
    }
}
