<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Insurance;

use App\Actions\Insurance\ApplyRemittanceAction;
use App\Actions\Insurance\RecordInsuranceRemittanceAction;
use App\Actions\Insurance\ReverseRemittanceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Insurance\ApplyRemittanceRequest;
use App\Http\Requests\Insurance\StoreRemittanceRequest;
use App\Http\Resources\Insurance\RemittanceResource;
use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\InsurancePayer;
use App\Models\InsuranceRemittance;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RemittanceController extends Controller
{
    public function __construct(
        private readonly RecordInsuranceRemittanceAction $recordRemittance,
        private readonly ApplyRemittanceAction $applyRemittance,
        private readonly ReverseRemittanceAction $reverseRemittance,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', InsuranceRemittance::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $remittances = InsuranceRemittance::query()
            ->with('payer')
            ->where('company_id', $companyId)
            ->when($request->has('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->has('payer_uuid'), function ($q) use ($request) {
                $payerId = InsurancePayer::query()
                    ->where('uuid', $request->string('payer_uuid'))
                    ->value('id');
                $q->where('payer_id', $payerId ?? 0);
            })
            ->orderByDesc('received_at')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            RemittanceResource::collection($remittances),
            ['pagination' => [
                'total' => $remittances->total(),
                'per_page' => $remittances->perPage(),
                'current_page' => $remittances->currentPage(),
                'last_page' => $remittances->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function store(StoreRemittanceRequest $request): JsonResponse
    {
        $this->authorize('create', InsuranceRemittance::class);

        $company = Company::query()->where('uuid', $this->tenantService->activeCompanyUuid())->firstOrFail();
        $data = $request->validated();

        $payer = InsurancePayer::query()
            ->where('uuid', $data['payer_uuid'])
            ->where('company_id', $company->id)
            ->firstOrFail();

        $remittance = $this->recordRemittance->execute(
            $company,
            $this->tenantService->activeBranchId(),
            $payer,
            $data,
            $request->user(),
        );
        $remittance->load('payer');

        return ApiResponse::success(new RemittanceResource($remittance), null, Response::HTTP_CREATED);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $remittance = $this->resolve($uuid)->load(['payer', 'lines.claim']);
        $this->authorize('view', $remittance);

        return ApiResponse::success(new RemittanceResource($remittance), null, Response::HTTP_OK);
    }

    public function apply(ApplyRemittanceRequest $request, string $uuid): JsonResponse
    {
        $remittance = $this->resolve($uuid);
        $this->authorize('apply', $remittance);

        $remittance = $this->applyRemittance->execute($remittance, $request->validated()['lines'], $request->user());
        $remittance->load(['payer', 'lines.claim']);

        return ApiResponse::success(new RemittanceResource($remittance), null, Response::HTTP_OK);
    }

    public function reverse(Request $request, string $uuid): JsonResponse
    {
        $remittance = $this->resolve($uuid);
        $this->authorize('reverse', $remittance);

        $remittance = $this->reverseRemittance->execute($remittance, $request->user());
        $remittance->load(['payer', 'lines.claim']);

        return ApiResponse::success(new RemittanceResource($remittance), null, Response::HTTP_OK);
    }

    private function resolve(string $uuid): InsuranceRemittance
    {
        return InsuranceRemittance::query()
            ->where('uuid', $uuid)
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->firstOrFail();
    }
}
