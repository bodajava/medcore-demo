<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Actions\Pharmacy\CreatePrescriptionAction;
use App\Actions\Pharmacy\DispenseMedicationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\DispenseRequest;
use App\Http\Requests\Pharmacy\StorePrescriptionRequest;
use App\Http\Resources\Pharmacy\DispensingResource;
use App\Http\Resources\Pharmacy\PrescriptionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Doctor;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PrescriptionController extends Controller
{
    public function __construct(
        private readonly CreatePrescriptionAction $createPrescription,
        private readonly DispenseMedicationAction $dispenseMedication,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Prescription::class);

        $companyId = $this->tenantService->activeCompanyId();
        $perPage = (int) $request->input('per_page', 15);

        $prescriptions = Prescription::query()
            ->with(['patient', 'items.medication'])
            ->where('company_id', $companyId)
            ->when($request->has('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderBy('prescribed_at', 'desc')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            PrescriptionResource::collection($prescriptions),
            ['pagination' => [
                'total' => $prescriptions->total(),
                'per_page' => $prescriptions->perPage(),
                'current_page' => $prescriptions->currentPage(),
                'last_page' => $prescriptions->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $prescription = Prescription::query()
            ->with(['patient', 'items.medication', 'dispensings.items'])
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('view', $prescription);

        return ApiResponse::success(new PrescriptionResource($prescription), null, Response::HTTP_OK);
    }

    public function store(StorePrescriptionRequest $request): JsonResponse
    {
        $this->authorize('create', Prescription::class);

        $companyId = $this->tenantService->activeCompanyId();
        $data = $request->validated();

        $data['company_id'] = $companyId;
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
            $data['items'][$key]['medication_id'] = Medication::query()
                ->where('uuid', $item['medication_uuid'])
                ->where('company_id', $companyId)
                ->valueOrFail('id');
            unset($data['items'][$key]['medication_uuid']);
        }

        unset($data['patient_uuid'], $data['doctor_uuid'], $data['appointment_uuid']);

        $prescription = $this->createPrescription->execute($data, $request->user());
        $prescription->load(['patient', 'items.medication']);

        return ApiResponse::success(new PrescriptionResource($prescription), null, Response::HTTP_CREATED);
    }

    public function dispense(DispenseRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $prescription = Prescription::query()
            ->with(['items.medication'])
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('dispense', $prescription);

        $data = $request->validated();
        $branchId = isset($data['branch_uuid'])
            ? Branch::query()->where('uuid', $data['branch_uuid'])->where('company_id', $companyId)->valueOrFail('id')
            : $this->tenantService->activeBranchId();

        $hasControlled = $prescription->items->contains(fn (PrescriptionItem $item): bool => $item->medication->controlled_substance);

        if ($hasControlled) {
            $this->authorize('controlledDispense', $prescription);
        }

        $dispensing = $this->dispenseMedication->execute(
            $prescription,
            $branchId,
            $data['items'],
            $request->user(),
            $hasControlled,
            $data['notes'] ?? null,
        );
        $dispensing->load(['items', 'prescription']);

        return ApiResponse::success(new DispensingResource($dispensing), null, Response::HTTP_CREATED);
    }
}
