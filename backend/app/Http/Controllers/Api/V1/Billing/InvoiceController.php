<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Billing;

use App\Actions\Billing\CancelInvoiceAction;
use App\Actions\Billing\CreateInvoiceAction;
use App\Actions\Billing\IssueInvoiceAction;
use App\Actions\Billing\RecordPaymentAction;
use App\Actions\Billing\RefundPaymentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\CancelInvoiceRequest;
use App\Http\Requests\Billing\RecordPaymentRequest;
use App\Http\Requests\Billing\RefundPaymentRequest;
use App\Http\Requests\Billing\StoreInvoiceRequest;
use App\Http\Resources\Billing\InvoiceResource;
use App\Http\Resources\Billing\PaymentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly CreateInvoiceAction $createInvoice,
        private readonly IssueInvoiceAction $issueInvoice,
        private readonly CancelInvoiceAction $cancelInvoice,
        private readonly RecordPaymentAction $recordPayment,
        private readonly RefundPaymentAction $refundPayment,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $invoices = Invoice::query()
            ->with(['patient', 'items'])
            ->where('company_id', $companyId)
            ->when($request->has('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->boolean('overdue_only'), fn ($q) => $q->overdue())
            ->when($request->filled('patient_uuid'), fn ($q) => $q->whereHas('patient', fn ($p) => $p->where('uuid', $request->string('patient_uuid'))))
            ->orderBy('created_at', 'desc')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            InvoiceResource::collection($invoices),
            ['pagination' => [
                'total' => $invoices->total(),
                'per_page' => $invoices->perPage(),
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $invoice = Invoice::query()
            ->with(['patient', 'items', 'payments', 'claims'])
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('view', $invoice);

        return ApiResponse::success(new InvoiceResource($invoice), null, Response::HTTP_OK);
    }

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $companyId = $this->tenantService->activeCompanyId();
        $data = $request->validated();

        $data['company_id'] = $companyId;
        $data['patient_id'] = Patient::query()
            ->where('uuid', $data['patient_uuid'])
            ->where('company_id', $companyId)
            ->valueOrFail('id');
        $data['appointment_id'] = isset($data['appointment_uuid'])
            ? Appointment::query()
                ->where('uuid', $data['appointment_uuid'])
                ->where('company_id', $companyId)
                ->value('id')
            : null;
        unset($data['patient_uuid'], $data['appointment_uuid']);

        $invoice = $this->createInvoice->execute($data, $request->user());
        $invoice->load(['patient', 'items']);

        return ApiResponse::success(new InvoiceResource($invoice), null, Response::HTTP_CREATED);
    }

    public function issue(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $invoice = Invoice::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('issue', $invoice);

        $invoice = $this->issueInvoice->execute($invoice, $request->user());
        $invoice->load(['patient', 'items']);

        return ApiResponse::success(new InvoiceResource($invoice), null, Response::HTTP_OK);
    }

    public function cancel(CancelInvoiceRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $invoice = Invoice::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('cancel', $invoice);

        $invoice = $this->cancelInvoice->execute($invoice, $request->user(), $request->validated('reason'));
        $invoice->load(['patient', 'items']);

        return ApiResponse::success(new InvoiceResource($invoice), null, Response::HTTP_OK);
    }

    public function recordPayment(RecordPaymentRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $invoice = Invoice::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('create', Payment::class);

        $data = $request->validated();
        $payment = $this->recordPayment->execute(
            $invoice,
            $data['method'],
            $data['amount'],
            $request->user(),
            $data['paid_at'] ?? null,
            $data['reference'] ?? null,
            $data['notes'] ?? null,
        );
        $payment->load('invoice');

        return ApiResponse::success(new PaymentResource($payment), null, Response::HTTP_CREATED);
    }

    public function refundPayment(RefundPaymentRequest $request, string $invoiceUuid, string $paymentUuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $payment = Payment::query()
            ->where('uuid', $paymentUuid)
            ->where('company_id', $companyId)
            ->whereHas('invoice', fn ($q) => $q->where('uuid', $invoiceUuid))
            ->firstOrFail();

        $this->authorize('refund', $payment);

        $payment = $this->refundPayment->execute($payment, $request->user(), $request->validated('reason'));
        $payment->load('invoice');

        return ApiResponse::success(new PaymentResource($payment), null, Response::HTTP_OK);
    }
}
