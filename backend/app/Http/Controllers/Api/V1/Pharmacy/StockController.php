<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Actions\Pharmacy\AdjustStockAction;
use App\Actions\Pharmacy\TransferStockAction;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\AdjustStockRequest;
use App\Http\Requests\Pharmacy\TransferStockRequest;
use App\Http\Resources\Pharmacy\MedicationBatchResource;
use App\Http\Resources\Pharmacy\StockMovementResource;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Models\MedicationBatch;
use App\Models\StockMovement;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StockController extends Controller
{
    public function __construct(
        private readonly AdjustStockAction $adjustStock,
        private readonly TransferStockAction $transferStock,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MedicationBatch::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();
        $perPage = (int) $request->input('per_page', 15);

        $batches = MedicationBatch::query()
            ->with(['medication', 'branch'])
            ->where('company_id', $companyId)
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->boolean('low_stock_only'), fn ($q) => $q->whereColumn('quantity_available', '<=', 'reorder_level'))
            ->orderBy('expiry_date')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            MedicationBatchResource::collection($batches),
            ['pagination' => [
                'total' => $batches->total(),
                'per_page' => $batches->perPage(),
                'current_page' => $batches->currentPage(),
                'last_page' => $batches->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function movements(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MedicationBatch::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $movements = StockMovement::query()
            ->with('medication')
            ->where('company_id', $companyId)
            ->when($request->has('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->orderBy('occurred_at', 'desc')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            StockMovementResource::collection($movements),
            ['pagination' => [
                'total' => $movements->total(),
                'per_page' => $movements->perPage(),
                'current_page' => $movements->currentPage(),
                'last_page' => $movements->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function adjust(AdjustStockRequest $request, int $id): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $batch = MedicationBatch::query()
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('manage', $batch);

        $data = $request->validated();
        $type = $data['type'] === 'return'
            ? StockMovementType::Return
            : ($data['type'] === 'expire' ? StockMovementType::Expire : StockMovementType::Adjust);

        $batch = $this->adjustStock->execute($batch, [
            'type' => $type,
            'quantity' => $type === StockMovementType::Return ? (float) $data['quantity'] : -((float) $data['quantity']),
            'reason' => $data['reason'] ?? null,
        ], $request->user());
        $batch->load('branch');

        return ApiResponse::success(new MedicationBatchResource($batch), null, Response::HTTP_OK);
    }

    public function transfer(TransferStockRequest $request, int $id): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $batch = MedicationBatch::query()
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('manage', $batch);

        $data = $request->validated();
        $toBranch = Branch::query()
            ->where('uuid', $data['to_branch_uuid'])
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->transferStock->execute($batch, $toBranch, (float) $data['quantity'], $request->user());

        return ApiResponse::success(null, null, Response::HTTP_OK);
    }
}
