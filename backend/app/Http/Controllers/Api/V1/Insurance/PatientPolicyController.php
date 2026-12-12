<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Insurance;

use App\Actions\Insurance\DeactivatePatientPolicyAction;
use App\Actions\Insurance\RegisterPatientPolicyAction;
use App\Actions\Insurance\UpdatePatientPolicyAction;
use App\Actions\Insurance\VerifyInsuranceEligibilityAction;
use App\Actions\Insurance\VerifyPatientPolicyAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Insurance\RunEligibilityCheckRequest;
use App\Http\Requests\Insurance\StorePatientPolicyRequest;
use App\Http\Requests\Insurance\UpdatePatientPolicyRequest;
use App\Http\Resources\Insurance\EligibilityCheckResource;
use App\Http\Resources\Insurance\PatientPolicyResource;
use App\Http\Responses\ApiResponse;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\PatientInsurancePolicy;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PatientPolicyController extends Controller
{
    public function __construct(
        private readonly RegisterPatientPolicyAction $registerPolicy,
        private readonly UpdatePatientPolicyAction $updatePolicy,
        private readonly VerifyPatientPolicyAction $verifyPolicy,
        private readonly DeactivatePatientPolicyAction $deactivatePolicy,
        private readonly VerifyInsuranceEligibilityAction $runEligibility,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request, string $patientUuid): JsonResponse
    {
        $this->authorize('viewAny', PatientInsurancePolicy::class);

        $patient = $this->resolvePatient($patientUuid);

        $policies = PatientInsurancePolicy::query()
            ->with(['plan.payer', 'patient'])
            ->where('company_id', $patient->company_id)
            ->where('patient_id', $patient->id)
            ->orderByDesc('is_primary')
            ->orderByDesc('created_at')
            ->get();

        return ApiResponse::success(PatientPolicyResource::collection($policies), null, Response::HTTP_OK);
    }

    public function store(StorePatientPolicyRequest $request, string $patientUuid): JsonResponse
    {
        $this->authorize('create', PatientInsurancePolicy::class);

        $patient = $this->resolvePatient($patientUuid);
        $policy = $this->registerPolicy->execute($patient, $request->validated(), $request->user());
        $policy->load(['plan.payer', 'patient']);

        return ApiResponse::success(new PatientPolicyResource($policy), null, Response::HTTP_CREATED);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $policy = $this->resolve($uuid)->load(['plan.payer', 'patient']);
        $this->authorize('view', $policy);

        return ApiResponse::success(new PatientPolicyResource($policy), null, Response::HTTP_OK);
    }

    public function update(UpdatePatientPolicyRequest $request, string $uuid): JsonResponse
    {
        $policy = $this->resolve($uuid);
        $this->authorize('update', $policy);

        $policy = $this->updatePolicy->execute($policy, $request->validated(), $request->user());
        $policy->load(['plan.payer', 'patient']);

        return ApiResponse::success(new PatientPolicyResource($policy), null, Response::HTTP_OK);
    }

    public function verify(Request $request, string $uuid): JsonResponse
    {
        $policy = $this->resolve($uuid);
        $this->authorize('verify', $policy);

        $policy = $this->verifyPolicy->execute($policy, $request->user());
        $policy->load(['plan.payer', 'patient']);

        return ApiResponse::success(new PatientPolicyResource($policy), null, Response::HTTP_OK);
    }

    public function deactivate(Request $request, string $uuid): JsonResponse
    {
        $policy = $this->resolve($uuid);
        $this->authorize('deactivate', $policy);

        $policy = $this->deactivatePolicy->execute($policy, $request->user());
        $policy->load(['plan.payer', 'patient']);

        return ApiResponse::success(new PatientPolicyResource($policy), null, Response::HTTP_OK);
    }

    public function eligibilityHistory(Request $request, string $uuid): JsonResponse
    {
        $policy = $this->resolve($uuid);
        $this->authorize('view', $policy);

        $checks = $policy->eligibilityChecks()
            ->orderByDesc('checked_at')
            ->limit(20)
            ->get();

        return ApiResponse::success(EligibilityCheckResource::collection($checks), null, Response::HTTP_OK);
    }

    public function runEligibilityCheck(RunEligibilityCheckRequest $request, string $uuid): JsonResponse
    {
        $policy = $this->resolve($uuid);
        $this->authorize('runEligibility', $policy);

        $encounter = null;
        if ($request->filled('encounter_uuid')) {
            $encounter = Encounter::query()
                ->where('uuid', $request->string('encounter_uuid'))
                ->where('company_id', $policy->company_id)
                ->where('patient_id', $policy->patient_id)
                ->firstOrFail();
        }

        $check = $this->runEligibility->execute(
            $policy,
            $encounter,
            $this->tenantService->activeBranchId(),
            $request->user(),
        );

        return ApiResponse::success(new EligibilityCheckResource($check), null, Response::HTTP_CREATED);
    }

    private function resolvePatient(string $patientUuid): Patient
    {
        return Patient::query()
            ->where('uuid', $patientUuid)
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->firstOrFail();
    }

    private function resolve(string $uuid): PatientInsurancePolicy
    {
        return PatientInsurancePolicy::query()
            ->where('uuid', $uuid)
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->firstOrFail();
    }
}
