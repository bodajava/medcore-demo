<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Insurance;

use App\Actions\Insurance\CreateInsurancePayerAction;
use App\Actions\Insurance\UpdateInsurancePayerAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Insurance\StoreInsurancePayerRequest;
use App\Http\Requests\Insurance\UpdateInsurancePayerRequest;
use App\Http\Resources\Insurance\PayerResource;
use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\InsurancePayer;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PayerController extends Controller
{
    public function __construct(
        private readonly CreateInsurancePayerAction $createPayer,
        private readonly UpdateInsurancePayerAction $updatePayer,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', InsurancePayer::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $payers = InsurancePayer::query()
            ->where('company_id', $companyId)
            ->when($request->has('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->has('q'), fn ($q) => $q->where(function ($query) use ($request) {
                $search = (string) $request->string('q');
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            PayerResource::collection($payers),
            ['pagination' => [
                'total' => $payers->total(),
                'per_page' => $payers->perPage(),
                'current_page' => $payers->currentPage(),
                'last_page' => $payers->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function store(StoreInsurancePayerRequest $request): JsonResponse
    {
        $this->authorize('create', InsurancePayer::class);

        $company = Company::query()->where('uuid', $this->tenantService->activeCompanyUuid())->firstOrFail();
        $payer = $this->createPayer->execute($company, $request->validated(), $request->user());

        return ApiResponse::success(new PayerResource($payer), null, Response::HTTP_CREATED);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $payer = $this->resolve($uuid);
        $this->authorize('view', $payer);

        return ApiResponse::success(new PayerResource($payer), null, Response::HTTP_OK);
    }

    public function update(UpdateInsurancePayerRequest $request, string $uuid): JsonResponse
    {
        $payer = $this->resolve($uuid);
        $this->authorize('update', $payer);

        $payer = $this->updatePayer->execute($payer, $request->validated(), $request->user());

        return ApiResponse::success(new PayerResource($payer), null, Response::HTTP_OK);
    }

    private function resolve(string $uuid): InsurancePayer
    {
        return InsurancePayer::query()
            ->where('uuid', $uuid)
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->firstOrFail();
    }
}
