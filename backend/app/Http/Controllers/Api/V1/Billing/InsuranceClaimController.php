<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Billing;

use App\Actions\Billing\CreateInsuranceClaimAction;
use App\Actions\Billing\ProcessInsuranceClaimAction;
use App\Actions\Billing\SubmitInsuranceClaimAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\ProcessInsuranceClaimRequest;
use App\Http\Requests\Billing\StoreInsuranceClaimRequest;
use App\Http\Resources\Billing\InsuranceClaimResource;
use App\Http\Responses\ApiResponse;
use App\Models\InsuranceClaim;
use App\Models\Invoice;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InsuranceClaimController extends Controller
{
    public function __construct(
        private readonly CreateInsuranceClaimAction $createClaim,
        private readonly SubmitInsuranceClaimAction $submitClaim,
        private readonly ProcessInsuranceClaimAction $processClaim,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', InsuranceClaim::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $claims = InsuranceClaim::query()
            ->with('invoice')
            ->where('company_id', $companyId)
            ->when($request->has('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderBy('created_at', 'desc')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            InsuranceClaimResource::collection($claims),
            ['pagination' => [
                'total' => $claims->total(),
                'per_page' => $claims->perPage(),
                'current_page' => $claims->currentPage(),
                'last_page' => $claims->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function store(StoreInsuranceClaimRequest $request, string $invoiceUuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $invoice = Invoice::query()
            ->where('uuid', $invoiceUuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('create', InsuranceClaim::class);

        $data = $request->validated();
        $claim = $this->createClaim->execute($invoice, $data['provider'], $data['policy_number'] ?? null);
        $claim->load('invoice');

        return ApiResponse::success(new InsuranceClaimResource($claim), null, Response::HTTP_CREATED);
    }

    public function submit(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $claim = InsuranceClaim::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('manage', $claim);

        $claim = $this->submitClaim->execute($claim);
        $claim->load('invoice');

        return ApiResponse::success(new InsuranceClaimResource($claim), null, Response::HTTP_OK);
    }

    public function process(ProcessInsuranceClaimRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $claim = InsuranceClaim::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('manage', $claim);

        $data = $request->validated();
        $claim = $this->processClaim->execute(
            $claim,
            $data['approved'],
            $data['approved_amount'] ?? null,
            $data['rejection_reason'] ?? null,
        );
        $claim->load('invoice');

        return ApiResponse::success(new InsuranceClaimResource($claim), null, Response::HTTP_OK);
    }
}
