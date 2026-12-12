<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\EMR;

use App\Actions\EMR\RecordPatientAllergyAction;
use App\Actions\EMR\UpdatePatientAllergyAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\EMR\StorePatientAllergyRequest;
use App\Http\Requests\EMR\UpdatePatientAllergyRequest;
use App\Http\Resources\EMR\PatientAllergyResource;
use App\Http\Responses\ApiResponse;
use App\Models\Patient;
use App\Models\PatientAllergy;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PatientAllergyController extends Controller
{
    public function __construct(
        private readonly RecordPatientAllergyAction $recordAllergy,
        private readonly UpdatePatientAllergyAction $updateAllergy,
        private readonly TenantService $tenantService,
    ) {}

    public function index(string $patientUuid): JsonResponse
    {
        $this->authorize('viewAny', PatientAllergy::class);

        $companyId = $this->tenantService->activeCompanyId();

        $patient = Patient::query()
            ->where('uuid', $patientUuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $allergies = PatientAllergy::query()
            ->where('company_id', $companyId)
            ->where('patient_id', $patient->id)
            ->orderByDesc('updated_at')
            ->get();

        return ApiResponse::success(PatientAllergyResource::collection($allergies), null, Response::HTTP_OK);
    }

    public function store(StorePatientAllergyRequest $request, string $patientUuid): JsonResponse
    {
        $this->authorize('create', PatientAllergy::class);

        $companyId = $this->tenantService->activeCompanyId();

        $patient = Patient::query()
            ->where('uuid', $patientUuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $allergy = $this->recordAllergy->execute($patient, $request->validated(), $request->user());

        return ApiResponse::success(new PatientAllergyResource($allergy), null, Response::HTTP_CREATED);
    }

    public function update(UpdatePatientAllergyRequest $request, string $patientUuid, int $allergyId): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();

        $patient = Patient::query()
            ->where('uuid', $patientUuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $allergy = PatientAllergy::query()
            ->where('company_id', $companyId)
            ->where('patient_id', $patient->id)
            ->findOrFail($allergyId);

        $this->authorize('update', $allergy);

        $allergy = $this->updateAllergy->execute($allergy, $request->validated(), $request->user());

        return ApiResponse::success(new PatientAllergyResource($allergy), null, Response::HTTP_OK);
    }
}
