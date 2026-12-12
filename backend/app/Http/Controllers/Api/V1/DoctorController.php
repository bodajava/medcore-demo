<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Doctor\CreateDoctorAction;
use App\Actions\Doctor\UpdateDoctorAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Doctor\StoreDoctorRequest;
use App\Http\Requests\Doctor\UpdateDoctorRequest;
use App\Http\Resources\Doctor\DoctorResource;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Models\Doctor;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DoctorController extends Controller
{
    public function __construct(
        private readonly CreateDoctorAction $createDoctor,
        private readonly UpdateDoctorAction $updateDoctor,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Doctor::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchUuid = $this->tenantService->activeBranchUuid();

        $perPage = (int) $request->input('per_page', 15);
        $doctors = Doctor::query()
            ->where('company_id', $companyId)
            ->when($branchUuid !== null, fn ($q) => $q->whereHas('branches', fn ($b) => $b->where('uuid', $branchUuid)))
            ->with('branches')
            ->orderBy('created_at', 'desc')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            DoctorResource::collection($doctors),
            ['pagination' => [
                'total' => $doctors->total(),
                'per_page' => $doctors->perPage(),
                'current_page' => $doctors->currentPage(),
                'last_page' => $doctors->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $doctor = Doctor::query()
            ->with('branches')
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('view', $doctor);

        return ApiResponse::success(
            new DoctorResource($doctor),
            null,
            Response::HTTP_OK,
        );
    }

    public function store(StoreDoctorRequest $request): JsonResponse
    {
        $this->authorize('create', Doctor::class);

        $companyId = $this->tenantService->activeCompanyId();
        $data = $request->validated();
        $branches = $data['branches'] ?? [];
        unset($data['branches']);

        $doctor = $this->createDoctor->execute($data, $request->user());

        if (! empty($branches)) {
            $branchIds = Branch::query()
                ->whereIn('uuid', $branches)
                ->where('company_id', $companyId)
                ->pluck('id')
                ->toArray();

            if (! empty($branchIds)) {
                $syncData = [];
                foreach ($branchIds as $branchId) {
                    $syncData[$branchId] = ['is_primary' => count($syncData) === 0];
                }
                $doctor->branches()->sync($syncData);
            }
        }

        $doctor->load('branches');

        return ApiResponse::success(
            new DoctorResource($doctor),
            null,
            Response::HTTP_CREATED,
        );
    }

    public function update(UpdateDoctorRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $doctor = Doctor::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('update', $doctor);

        $doctor = $this->updateDoctor->execute(
            $doctor,
            $request->validated(),
            $request->user(),
        );

        $doctor->load('branches');

        return ApiResponse::success(
            new DoctorResource($doctor),
            null,
            Response::HTTP_OK,
        );
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $doctor = Doctor::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('delete', $doctor);

        $doctor->delete();

        return ApiResponse::success(null, null, Response::HTTP_NO_CONTENT);
    }
}
