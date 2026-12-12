<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Insurance;

use App\Actions\Insurance\AcknowledgeInsuranceClaimAction;
use App\Actions\Insurance\AdjudicateInsuranceClaimAction;
use App\Actions\Insurance\CancelInsuranceClaimAction;
use App\Actions\Insurance\CloseInsuranceClaimAction;
use App\Actions\Insurance\CreateClaimFromInvoiceAction;
use App\Actions\Insurance\ResubmitInsuranceClaimAction;
use App\Actions\Insurance\SubmitInsuranceClaimAction;
use App\Actions\Insurance\ValidateClaimAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Insurance\AdjudicateClaimRequest;
use App\Http\Requests\Insurance\CreateClaimFromInvoiceRequest;
use App\Http\Resources\Insurance\ClaimResource;
use App\Http\Responses\ApiResponse;
use App\Models\InsuranceClaim;
use App\Models\InsurancePayer;
use App\Models\Invoice;
use App\Models\Patient;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ClaimController extends Controller
{
    public function __construct(
        private readonly CreateClaimFromInvoiceAction $createClaim,
        private readonly ValidateClaimAction $validateClaim,
        private readonly SubmitInsuranceClaimAction $submitClaim,
        private readonly AcknowledgeInsuranceClaimAction $acknowledgeClaim,
        private readonly AdjudicateInsuranceClaimAction $adjudicateClaim,
        private readonly ResubmitInsuranceClaimAction $resubmitClaim,
        private readonly CloseInsuranceClaimAction $closeClaim,
        private readonly CancelInsuranceClaimAction $cancelClaim,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewRevenueCycle', InsuranceClaim::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $claims = InsuranceClaim::query()
            ->with(['patient', 'invoice', 'payer', 'plan'])
            ->where('company_id', $companyId)
            ->when($request->has('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->has('payer_uuid'), function ($q) use ($request) {
                $payerId = InsurancePayer::query()
                    ->where('uuid', $request->string('payer_uuid'))
                    ->value('id');
                $q->where('payer_id', $payerId ?? 0);
            })
            ->when($request->has('patient_uuid'), function ($q) use ($request) {
                $patientId = Patient::query()
                    ->where('uuid', $request->string('patient_uuid'))
                    ->value('id');
                $q->where('patient_id', $patientId ?? 0);
            })
            ->when($request->has('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('from')))
            ->when($request->has('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('to')))
            ->when($request->has('q'), function ($q) use ($request) {
                $search = (string) $request->string('q');
                $q->where('claim_number', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($query) => $query->where('name', 'like', "%{$search}%"));
            })
            ->orderByDesc('created_at')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            ClaimResource::collection($claims),
            ['pagination' => [
                'total' => $claims->total(),
                'per_page' => $claims->perPage(),
                'current_page' => $claims->currentPage(),
                'last_page' => $claims->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function createFromInvoice(CreateClaimFromInvoiceRequest $request, string $invoiceUuid): JsonResponse
    {
        $this->authorize('createRevenueCycle', InsuranceClaim::class);

        $invoice = Invoice::query()
            ->where('uuid', $invoiceUuid)
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->with('items')
            ->firstOrFail();

        $claim = $this->createClaim->execute($invoice, $request->validated(), $request->user());
        $claim->load(['patient', 'invoice', 'payer', 'plan', 'policy', 'lines']);

        return ApiResponse::success(new ClaimResource($claim), null, Response::HTTP_CREATED);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $claim = $this->resolve($uuid)->load([
            'patient', 'invoice', 'payer', 'plan', 'policy', 'encounter',
            'preAuthorization', 'parentClaim', 'lines', 'submissions',
        ]);
        $this->authorize('viewRevenueCycle', $claim);

        return ApiResponse::success(new ClaimResource($claim), null, Response::HTTP_OK);
    }

    public function validateClaim(Request $request, string $uuid): JsonResponse
    {
        $claim = $this->resolve($uuid);
        $this->authorize('submitRevenueCycle', $claim);

        $claim = $this->validateClaim->execute($claim, $request->user());

        return ApiResponse::success(new ClaimResource($claim), null, Response::HTTP_OK);
    }

    public function submit(Request $request, string $uuid): JsonResponse
    {
        $claim = $this->resolve($uuid);
        $this->authorize('submitRevenueCycle', $claim);

        $claim = $this->submitClaim->execute($claim, $request->user());

        return ApiResponse::success(new ClaimResource($claim), null, Response::HTTP_OK);
    }

    public function acknowledge(Request $request, string $uuid): JsonResponse
    {
        $claim = $this->resolve($uuid);
        $this->authorize('submitRevenueCycle', $claim);

        $claim = $this->acknowledgeClaim->execute($claim, $request->user());

        return ApiResponse::success(new ClaimResource($claim), null, Response::HTTP_OK);
    }

    public function adjudicate(AdjudicateClaimRequest $request, string $uuid): JsonResponse
    {
        $claim = $this->resolve($uuid);
        $this->authorize('adjudicateRevenueCycle', $claim);

        $data = $request->validated();
        $claim = $this->adjudicateClaim->execute(
            $claim,
            $data['lines'],
            $data['decision'] ?? null,
            $request->user(),
        );
        $claim->load(['patient', 'invoice', 'payer', 'plan', 'lines']);

        return ApiResponse::success(new ClaimResource($claim), null, Response::HTTP_OK);
    }

    public function resubmit(Request $request, string $uuid): JsonResponse
    {
        $claim = $this->resolve($uuid);
        $this->authorize('resubmitRevenueCycle', $claim);

        $child = $this->resubmitClaim->execute($claim, $request->user());
        $child->load(['patient', 'invoice', 'payer', 'plan', 'lines']);

        return ApiResponse::success(new ClaimResource($child), null, Response::HTTP_CREATED);
    }

    public function close(Request $request, string $uuid): JsonResponse
    {
        $claim = $this->resolve($uuid);
        $this->authorize('adjudicateRevenueCycle', $claim);

        $claim = $this->closeClaim->execute($claim, $request->user());

        return ApiResponse::success(new ClaimResource($claim), null, Response::HTTP_OK);
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $claim = $this->resolve($uuid);
        $this->authorize('createRevenueCycle', $claim);

        $claim = $this->cancelClaim->execute($claim, $request->user());

        return ApiResponse::success(new ClaimResource($claim), null, Response::HTTP_OK);
    }

    private function resolve(string $uuid): InsuranceClaim
    {
        return InsuranceClaim::query()
            ->where('uuid', $uuid)
            ->where('company_id', $this->tenantService->activeCompanyId())
            ->firstOrFail();
    }
}
