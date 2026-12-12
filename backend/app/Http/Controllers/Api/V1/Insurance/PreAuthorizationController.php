<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Insurance;

use App\Actions\Insurance\CancelPreAuthorizationAction;
use App\Actions\Insurance\CreatePreAuthorizationAction;
use App\Actions\Insurance\DecidePreAuthorizationAction;
use App\Actions\Insurance\SubmitPreAuthorizationAction;
use App\Actions\Insurance\UpdatePreAuthorizationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Insurance\PreAuthorizationDecisionRequest;
use App\Http\Requests\Insurance\StorePreAuthorizationRequest;
use App\Http\Resources\Insurance\PreAuthorizationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Models\Encounter;
use App\Models\InsurancePreAuthorization;
use App\Models\Patient;
use App\Models\PatientInsurancePolicy;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreAuthorizationController extends Controller
{
    public function __construct(
        private readonly CreatePreAuthorizationAction $createPreAuthorization,
        private readonly UpdatePreAuthorizationAction $updatePreAuthorization,
        private readonly SubmitPreAuthorizationAction $submitPreAuthorization,
        private readonly DecidePreAuthorizationAction $decidePreAuthorization,
        private readonly CancelPreAuthorizationAction $cancelPreAuthorization,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', InsurancePreAuthorization::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $preAuthorizations = InsurancePreAuthorization::query()
            ->with('patient')
            ->where('company_id', $companyId)
            ->when($request->has('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->has('patient_uuid'), function ($q) use ($request) {
                $patientId = Patient::query()->where('uuid', $request->string('patient_uuid'))->value('id');
                $q->where('patient_id', $patientId ?? 0);
            })
            ->when($request->has('branch_uuid'), function ($q) use ($request) {
                $branchId = Branch::query()->where('uuid', $request->string('branch_uuid'))->value('id');
                $q->where('branch_id', $branchId ?? 0);
            })
            ->orderByDesc('requested_at')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            PreAuthorizationResource::collection($preAuthorizations),
            ['pagination' => [
                'total' => $preAuthorizations->total(),
                'per_page' => $preAuthorizations->perPage(),
                'current_page' => $preAuthorizations->currentPage(),
                'last_page' => $preAuthorizations->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function store(StorePreAuthorizationRequest $request): JsonResponse
    {
        $this->authorize('create', InsurancePreAuthorization::class);

        $companyId = $this->tenantService->activeCompanyId();
        $data = $request->validated();

        $patient = Patient::query()
            ->where('uuid', $data['patient_uuid'])
            ->where('company_id', $companyId)
            ->firstOrFail();

        $policy = PatientInsurancePolicy::query()
            ->where('uuid', $data['patient_insurance_policy_uuid'])
            ->where('company_id', $companyId)
            ->where('patient_id', $patient->id)
            ->firstOrFail();

        $encounter = null;
        if (isset($data['encounter_uuid'])) {
            $encounter = Encounter::query()
                ->where('uuid', $data['encounter_uuid'])
                ->where('company_id', $companyId)
                ->where('patient_id', $patient->id)
                ->firstOrFail();
        }

        $preAuthorization = $this->createPreAuthorization->execute(
            $policy,
            [
                'branch_id' => $this->tenantService->activeBranchId(),
                'service_type' => $data['service_type'],
                'requested_amount' => $data['requested_amount'],
                'notes' => $data['notes'] ?? null,
            ],
            $encounter,
            $request->user(),
        );

        return ApiResponse::success(new PreAuthorizationResource($preAuthorization), null, Response::HTTP_CREATED);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $preAuthorization = $this->resolve($uuid);
        $this->authorize('view', $preAuthorization);

        return ApiResponse::success(new PreAuthorizationResource($preAuthorization), null, Response::HTTP_OK);
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $preAuthorization = $this->resolve($uuid);
        $this->authorize('update', $preAuthorization);

        $validated = $request->validate([
            'service_type' => ['required', 'string', 'max:50'],
            'requested_amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $preAuthorization = $this->updatePreAuthorization->execute($preAuthorization, $validated, $request->user());

        return ApiResponse::success(new PreAuthorizationResource($preAuthorization), null, Response::HTTP_OK);
    }

    public function submit(Request $request, string $uuid): JsonResponse
    {
        $preAuthorization = $this->resolve($uuid);
        $this->authorize('submit', $preAuthorization);

        $preAuthorization = $this->submitPreAuthorization->execute($preAuthorization, $request->user());

        return ApiResponse::success(new PreAuthorizationResource($preAuthorization), null, Response::HTTP_OK);
    }

    public function decision(PreAuthorizationDecisionRequest $request, string $uuid): JsonResponse
    {
        $preAuthorization = $this->resolve($uuid);
        $this->authorize('decide', $preAuthorization);

        $preAuthorization = $this->decidePreAuthorization->execute($preAuthorization, $request->validated(), $request->user());

        return ApiResponse::success(new PreAuthorizationResource($preAuthorization), null, Response::HTTP_OK);
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $preAuthorization = $this->resolve($uuid);
        $this->authorize('update', $preAuthorization);

        $preAuthorization = $this->cancelPreAuthorization->execute($preAuthorization, $request->user());

        return ApiResponse::success(new PreAuthorizationResource($preAuthorization), null, Response::HTTP_OK);
    }

    private function resolve(string $uuid): InsurancePreAuthorization
    {
        return InsurancePreAuthorization::query()
            ->where('uuid', $uuid)
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->firstOrFail();
    }
}
