<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Insurance;

use App\Actions\Insurance\CreateInsurancePlanAction;
use App\Actions\Insurance\UpdateInsurancePlanAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Insurance\StoreInsurancePlanRequest;
use App\Http\Requests\Insurance\UpdateInsurancePlanRequest;
use App\Http\Resources\Insurance\PlanResource;
use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\InsurancePayer;
use App\Models\InsurancePlan;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PlanController extends Controller
{
    public function __construct(
        private readonly CreateInsurancePlanAction $createPlan,
        private readonly UpdateInsurancePlanAction $updatePlan,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', InsurancePlan::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $plans = InsurancePlan::query()
            ->with('payer')
            ->where('company_id', $companyId)
            ->when($request->has('payer_uuid'), function ($q) use ($request) {
                $payerId = InsurancePayer::query()
                    ->where('uuid', $request->string('payer_uuid'))
                    ->value('id');
                $q->where('insurance_payer_id', $payerId ?? 0);
            })
            ->when($request->has('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->has('q'), fn ($q) => $q->where(function ($query) use ($request) {
                $search = (string) $request->string('q');
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            PlanResource::collection($plans),
            ['pagination' => [
                'total' => $plans->total(),
                'per_page' => $plans->perPage(),
                'current_page' => $plans->currentPage(),
                'last_page' => $plans->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function store(StoreInsurancePlanRequest $request): JsonResponse
    {
        $this->authorize('create', InsurancePlan::class);

        $company = Company::query()->where('uuid', $this->tenantService->activeCompanyUuid())->firstOrFail();
        $plan = $this->createPlan->execute($company, $request->validated(), $request->user());
        $plan->load('payer');

        return ApiResponse::success(new PlanResource($plan), null, Response::HTTP_CREATED);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->resolve($uuid)->load('payer');
        $this->authorize('view', $plan);

        return ApiResponse::success(new PlanResource($plan), null, Response::HTTP_OK);
    }

    public function update(UpdateInsurancePlanRequest $request, string $uuid): JsonResponse
    {
        $plan = $this->resolve($uuid);
        $this->authorize('update', $plan);

        $plan = $this->updatePlan->execute($plan, $request->validated(), $request->user());
        $plan->load('payer');

        return ApiResponse::success(new PlanResource($plan), null, Response::HTTP_OK);
    }

    private function resolve(string $uuid): InsurancePlan
    {
        return InsurancePlan::query()
            ->where('uuid', $uuid)
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->firstOrFail();
    }
}
