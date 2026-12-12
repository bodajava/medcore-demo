<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\EMR;

use App\Actions\EMR\RecordPatientChronicConditionAction;
use App\Actions\EMR\UpdatePatientChronicConditionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\EMR\StorePatientChronicConditionRequest;
use App\Http\Requests\EMR\UpdatePatientChronicConditionRequest;
use App\Http\Resources\EMR\PatientChronicConditionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Patient;
use App\Models\PatientChronicCondition;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PatientChronicConditionController extends Controller
{
    public function __construct(
        private readonly RecordPatientChronicConditionAction $recordCondition,
        private readonly UpdatePatientChronicConditionAction $updateCondition,
        private readonly TenantService $tenantService,
    ) {}

    public function index(string $patientUuid): JsonResponse
    {
        $this->authorize('viewAny', PatientChronicCondition::class);

        $companyId = $this->tenantService->activeCompanyId();

        $patient = Patient::query()
            ->where('uuid', $patientUuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $conditions = PatientChronicCondition::query()
            ->where('company_id', $companyId)
            ->where('patient_id', $patient->id)
            ->orderByDesc('updated_at')
            ->get();

        return ApiResponse::success(PatientChronicConditionResource::collection($conditions), null, Response::HTTP_OK);
    }

    public function store(StorePatientChronicConditionRequest $request, string $patientUuid): JsonResponse
    {
        $this->authorize('create', PatientChronicCondition::class);

        $companyId = $this->tenantService->activeCompanyId();

        $patient = Patient::query()
            ->where('uuid', $patientUuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $condition = $this->recordCondition->execute($patient, $request->validated(), $request->user());

        return ApiResponse::success(new PatientChronicConditionResource($condition), null, Response::HTTP_CREATED);
    }

    public function update(UpdatePatientChronicConditionRequest $request, string $patientUuid, int $conditionId): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        $patient = Patient::query()
            ->where('uuid', $patientUuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $condition = PatientChronicCondition::query()
            ->where('company_id', $companyId)
            ->where('patient_id', $patient->id)
            ->findOrFail($conditionId);

        $this->authorize('update', $condition);

        $condition = $this->updateCondition->execute($condition, $request->validated(), $request->user());

        return ApiResponse::success(new PatientChronicConditionResource($condition), null, Response::HTTP_OK);
    }
}
