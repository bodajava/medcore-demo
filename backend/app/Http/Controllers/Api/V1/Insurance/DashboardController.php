<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Insurance;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\InsuranceClaim;
use App\Services\Insurance\InsuranceDashboardService;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly InsuranceDashboardService $dashboard,
        private readonly TenantService $tenantService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $this->authorize('viewRevenueCycle', InsuranceClaim::class);

        $companyId = $this->tenantService->activeCompanyId();

        return ApiResponse::success($this->dashboard->forCompany($companyId), null, 200);
    }
}
