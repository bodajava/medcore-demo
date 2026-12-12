<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Laboratory;

use App\Actions\Laboratory\AmendLabResultAction;
use App\Actions\Laboratory\CancelLabOrderAction;
use App\Actions\Laboratory\CollectLabOrderAction;
use App\Actions\Laboratory\CreateLabOrderAction;
use App\Actions\Laboratory\SubmitLabResultsAction;
use App\Actions\Laboratory\VerifyLabResultsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Laboratory\AmendLabResultRequest;
use App\Http\Requests\Laboratory\CollectLabOrderRequest;
use App\Http\Requests\Laboratory\StoreLabOrderRequest;
use App\Http\Requests\Laboratory\SubmitLabResultsRequest;
use App\Http\Requests\Laboratory\VerifyLabResultsRequest;
use App\Http\Resources\Laboratory\LabOrderResource;
use App\Http\Resources\Laboratory\LabResultResource;
use App\Http\Responses\ApiResponse;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\LabOrder;
use App\Models\LabResult;
use App\Models\LabTestCatalog;
use App\Models\Patient;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LabOrderController extends Controller
{
    public function __construct(
        private readonly CreateLabOrderAction $createOrder,
        private readonly CancelLabOrderAction $cancelOrder,
        private readonly CollectLabOrderAction $collectOrder,
        private readonly SubmitLabResultsAction $submitResults,
        private readonly VerifyLabResultsAction $verifyResults,
        private readonly AmendLabResultAction $amendResult,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', LabOrder::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $orders = LabOrder::query()
            ->with(['patient', 'items.labTest'])
            ->where('company_id', $companyId)
            ->when($request->has('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderBy('ordered_at', 'desc')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            LabOrderResource::collection($orders),
            ['pagination' => [
                'total' => $orders->total(),
                'per_page' => $orders->perPage(),
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $order = LabOrder::query()
            ->with(['patient', 'items.labTest', 'items.results'])
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('view', $order);

        return ApiResponse::success(new LabOrderResource($order), null, Response::HTTP_OK);
    }

    public function store(StoreLabOrderRequest $request): JsonResponse
    {
        $this->authorize('create', LabOrder::class);

        $companyId = $this->tenantService->activeCompanyId();
        $data = $request->validated();

        $data['company_id'] = $companyId;
        $data['branch_id'] = $this->tenantService->activeBranchId();
        $data['patient_id'] = Patient::query()
            ->where('uuid', $data['patient_uuid'])
            ->where('company_id', $companyId)
            ->valueOrFail('id');
        $data['doctor_id'] = isset($data['doctor_uuid'])
            ? Doctor::query()->where('uuid', $data['doctor_uuid'])->where('company_id', $companyId)->value('id')
            : null;
        $data['appointment_id'] = isset($data['appointment_uuid'])
            ? Appointment::query()->where('uuid', $data['appointment_uuid'])->where('company_id', $companyId)->value('id')
            : null;

        foreach ($data['items'] as $key => $item) {
            $data['items'][$key]['lab_test_catalog_id'] = LabTestCatalog::query()
                ->where('uuid', $item['lab_test_uuid'])
                ->where('company_id', $companyId)
                ->valueOrFail('id');
            unset($data['items'][$key]['lab_test_uuid']);
        }

        unset($data['patient_uuid'], $data['doctor_uuid'], $data['appointment_uuid']);

        $order = $this->createOrder->execute($data, $request->user());
        $order->load(['patient', 'items.labTest']);

        return ApiResponse::success(new LabOrderResource($order), null, Response::HTTP_CREATED);
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $order = LabOrder::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('cancel', $order);

        $order = $this->cancelOrder->execute($order, (string) $request->string('reason'));
        $order->load(['patient', 'items.labTest']);

        return ApiResponse::success(new LabOrderResource($order), null, Response::HTTP_OK);
    }

    public function collect(CollectLabOrderRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $order = LabOrder::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('collect', $order);

        $order = $this->collectOrder->execute($order, $request->validated('specimens'));
        $order->load(['patient', 'items.labTest']);

        return ApiResponse::success(new LabOrderResource($order), null, Response::HTTP_OK);
    }

    public function submitResults(SubmitLabResultsRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $order = LabOrder::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('result', $order);

        $order = $this->submitResults->execute($order, $request->validated('results'), $request->user());
        $order->load(['patient', 'items.labTest', 'items.results']);

        return ApiResponse::success(new LabOrderResource($order), null, Response::HTTP_OK);
    }

    public function verifyResults(VerifyLabResultsRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $order = LabOrder::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('verify', $order);

        $order = $this->verifyResults->execute($order, $request->validated('result_ids'), $request->user());
        $order->load(['patient', 'items.labTest', 'items.results']);

        return ApiResponse::success(new LabOrderResource($order), null, Response::HTTP_OK);
    }

    public function amendResult(AmendLabResultRequest $request, string $uuid, int $resultId): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $order = LabOrder::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $result = LabResult::query()
            ->where('id', $resultId)
            ->whereHas('labOrderItem', fn ($q) => $q->where('lab_order_id', $order->id))
            ->firstOrFail();

        $this->authorize('amend', $result);

        $amended = $this->amendResult->execute($result, $request->validated(), $request->user());

        return ApiResponse::success(new LabResultResource($amended), null, Response::HTTP_OK);
    }
}
