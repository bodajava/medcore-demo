<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Actions\Pharmacy\CreateMedicationAction;
use App\Actions\Pharmacy\ReceiveMedicationStockAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\ReceiveStockRequest;
use App\Http\Requests\Pharmacy\StoreMedicationRequest;
use App\Http\Resources\Pharmacy\MedicationBatchResource;
use App\Http\Resources\Pharmacy\MedicationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Models\Medication;
use App\Models\MedicationBatch;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MedicationController extends Controller
{
    public function __construct(
        private readonly CreateMedicationAction $createMedication,
        private readonly ReceiveMedicationStockAction $receiveStock,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Medication::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $medications = Medication::query()
            ->where('company_id', $companyId)
            ->when($request->boolean('controlled_only'), fn ($q) => $q->where('controlled_substance', true))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('generic_name', 'like', '%'.$request->string('search').'%')
                ->orWhere('brand_name', 'like', '%'.$request->string('search').'%')
                ->orWhere('sku', 'like', '%'.$request->string('search').'%')))
            ->orderBy('generic_name')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            MedicationResource::collection($medications),
            ['pagination' => [
                'total' => $medications->total(),
                'per_page' => $medications->perPage(),
                'current_page' => $medications->currentPage(),
                'last_page' => $medications->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $medication = Medication::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('view', $medication);

        return ApiResponse::success(new MedicationResource($medication), null, Response::HTTP_OK);
    }

    public function store(StoreMedicationRequest $request): JsonResponse
    {
        $this->authorize('create', Medication::class);

        $data = $request->validated();
        $data['company_id'] = $this->tenantService->activeCompanyId();

        $medication = $this->createMedication->execute($data, $request->user());

        return ApiResponse::success(new MedicationResource($medication), null, Response::HTTP_CREATED);
    }

    public function batches(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $medication = Medication::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('view', $medication);

        $batches = MedicationBatch::query()
            ->with('branch')
            ->where('medication_id', $medication->id)
            ->orderBy('expiry_date')
            ->get();

        return ApiResponse::success(
            MedicationBatchResource::collection($batches),
            ['meta' => ['total' => $batches->count()]],
            Response::HTTP_OK,
        );
    }

    public function receive(ReceiveStockRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $medication = Medication::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('manage', MedicationBatch::class);

        $data = $request->validated();
        $data['branch_id'] = Branch::query()
            ->where('uuid', $data['branch_uuid'])
            ->where('company_id', $companyId)
            ->valueOrFail('id');
        unset($data['branch_uuid']);

        $batch = $this->receiveStock->execute($medication, $data, $request->user());
        $batch->load('branch');

        return ApiResponse::success(new MedicationBatchResource($batch), null, Response::HTTP_CREATED);
    }
}
