<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Laboratory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Laboratory\StoreLabTestCatalogRequest;
use App\Http\Resources\Laboratory\LabTestCatalogResource;
use App\Http\Responses\ApiResponse;
use App\Models\LabTestCatalog;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LabTestCatalogController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', LabTestCatalog::class);

        $companyId = $this->tenantService->activeCompanyId();

        $tests = LabTestCatalog::query()
            ->where('company_id', $companyId)
            ->when($request->has('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->boolean('active_only'), fn ($q) => $q->where('is_active', true))
            ->orderBy('category')
            ->orderBy('code')
            ->get();

        return ApiResponse::success(
            LabTestCatalogResource::collection($tests),
            ['meta' => ['total' => $tests->count()]],
            Response::HTTP_OK,
        );
    }

    public function store(StoreLabTestCatalogRequest $request): JsonResponse
    {
        $this->authorize('create', LabTestCatalog::class);

        $data = $request->validated();
        $test = LabTestCatalog::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->tenantService->activeCompanyId(),
            'code' => $data['code'],
            'name' => $data['name'],
            'name_ar' => $data['name_ar'] ?? null,
            'category' => $data['category'],
            'specimen_type' => $data['specimen_type'],
            'unit' => $data['unit'] ?? null,
            'reference_range' => $data['reference_range'] ?? null,
            'price' => $data['price'] ?? '0.00',
            'turnaround_minutes' => $data['turnaround_minutes'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return ApiResponse::success(new LabTestCatalogResource($test), null, Response::HTTP_CREATED);
    }
}
