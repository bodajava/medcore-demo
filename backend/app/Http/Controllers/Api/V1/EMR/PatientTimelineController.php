<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\EMR;

use App\Http\Controllers\Controller;
use App\Http\Resources\EMR\PatientTimelineItemResource;
use App\Http\Responses\ApiResponse;
use App\Models\Encounter;
use App\Models\Patient;
use App\Services\Clinical\PatientTimelineService;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PatientTimelineController extends Controller
{
    public function __construct(
        private readonly PatientTimelineService $timeline,
        private readonly TenantService $tenantService,
    ) {}

    public function show(Request $request, string $patientUuid): JsonResponse
    {
        $this->authorize('viewAny', Encounter::class);

        $companyId = $this->tenantService->activeCompanyId();

        $patient = Patient::query()
            ->where('uuid', $patientUuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $limit = min((int) $request->input('limit', 50), 200);

        $items = $this->timeline->forPatient($patient, $limit);

        return ApiResponse::success(PatientTimelineItemResource::collection($items), null, Response::HTTP_OK);
    }
}
