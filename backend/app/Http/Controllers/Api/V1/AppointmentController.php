<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Appointment\CancelAppointmentAction;
use App\Actions\Appointment\CheckInAppointmentAction;
use App\Actions\Appointment\CompleteAppointmentAction;
use App\Actions\Appointment\CreateAppointmentAction;
use App\Actions\Appointment\UpdateAppointmentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Appointment\StoreAppointmentRequest;
use App\Http\Requests\Appointment\UpdateAppointmentRequest;
use App\Http\Resources\Appointment\AppointmentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Doctor;
use App\Models\Patient;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AppointmentController extends Controller
{
    public function __construct(
        private readonly CreateAppointmentAction $createAppointment,
        private readonly UpdateAppointmentAction $updateAppointment,
        private readonly CancelAppointmentAction $cancelAppointment,
        private readonly CheckInAppointmentAction $checkInAppointment,
        private readonly CompleteAppointmentAction $completeAppointment,
        private readonly TenantService $tenantService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Appointment::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $perPage = (int) $request->input('per_page', 15);
        $appointments = Appointment::query()
            ->where('company_id', $companyId)
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->with(['patient', 'doctor', 'branch'])
            ->orderBy('appointment_date', 'desc')
            ->orderBy('start_at', 'desc')
            ->paginate(min($perPage, 100));

        return ApiResponse::success(
            AppointmentResource::collection($appointments),
            ['pagination' => [
                'total' => $appointments->total(),
                'per_page' => $appointments->perPage(),
                'current_page' => $appointments->currentPage(),
                'last_page' => $appointments->lastPage(),
            ]],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $appointment = Appointment::query()
            ->with(['patient', 'doctor', 'branch'])
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('view', $appointment);

        return ApiResponse::success(
            new AppointmentResource($appointment),
            null,
            Response::HTTP_OK,
        );
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $this->authorize('create', Appointment::class);

        $companyId = $this->tenantService->activeCompanyId();
        $data = $request->validated();
        $data['patient_id'] = Patient::query()
            ->where('uuid', $data['patient_uuid'])
            ->where('company_id', $companyId)
            ->value('id');
        $data['doctor_id'] = Doctor::query()
            ->where('uuid', $data['doctor_uuid'])
            ->where('company_id', $companyId)
            ->value('id');
        $data['branch_id'] = Branch::query()
            ->where('uuid', $data['branch_uuid'])
            ->where('company_id', $companyId)
            ->value('id');
        unset($data['patient_uuid'], $data['doctor_uuid'], $data['branch_uuid']);

        $appointment = $this->createAppointment->execute($data, $request->user());

        $appointment->load(['patient', 'doctor', 'branch']);

        return ApiResponse::success(
            new AppointmentResource($appointment),
            null,
            Response::HTTP_CREATED,
        );
    }

    public function update(UpdateAppointmentRequest $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $appointment = Appointment::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('update', $appointment);

        $data = $request->validated();
        if (isset($data['patient_uuid'])) {
            $data['patient_id'] = Patient::query()
                ->where('uuid', $data['patient_uuid'])
                ->where('company_id', $companyId)
                ->value('id');
            unset($data['patient_uuid']);
        }
        if (isset($data['doctor_uuid'])) {
            $data['doctor_id'] = Doctor::query()
                ->where('uuid', $data['doctor_uuid'])
                ->where('company_id', $companyId)
                ->value('id');
            unset($data['doctor_uuid']);
        }
        if (isset($data['branch_uuid'])) {
            $data['branch_id'] = Branch::query()
                ->where('uuid', $data['branch_uuid'])
                ->where('company_id', $companyId)
                ->value('id');
            unset($data['branch_uuid']);
        }

        $appointment = $this->updateAppointment->execute($appointment, $data, $request->user());

        $appointment->load(['patient', 'doctor', 'branch']);

        return ApiResponse::success(
            new AppointmentResource($appointment),
            null,
            Response::HTTP_OK,
        );
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $appointment = Appointment::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('cancel', $appointment);

        $reason = (string) $request->input('reason', '');
        $appointment = $this->cancelAppointment->execute($appointment, $reason, $request->user());

        $appointment->load(['patient', 'doctor', 'branch']);

        return ApiResponse::success(
            new AppointmentResource($appointment),
            null,
            Response::HTTP_OK,
        );
    }

    public function checkIn(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $appointment = Appointment::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('checkIn', $appointment);

        $appointment = $this->checkInAppointment->execute($appointment, $request->user());

        $appointment->load(['patient', 'doctor', 'branch']);

        return ApiResponse::success(
            new AppointmentResource($appointment),
            null,
            Response::HTTP_OK,
        );
    }

    public function complete(Request $request, string $uuid): JsonResponse
    {
        $companyId = $this->tenantService->activeCompanyId();
        $appointment = Appointment::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $this->authorize('complete', $appointment);

        $appointment = $this->completeAppointment->execute($appointment, $request->user());

        $appointment->load(['patient', 'doctor', 'branch']);

        return ApiResponse::success(
            new AppointmentResource($appointment),
            null,
            Response::HTTP_OK,
        );
    }
}
