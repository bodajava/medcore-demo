<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Telemedicine\EndConsultationAction;
use App\Actions\Telemedicine\RelayConsultationSignalAction;
use App\Actions\Telemedicine\SaveConsultationNotesAction;
use App\Actions\Telemedicine\SendConsultationMessageAction;
use App\Actions\Telemedicine\StartConsultationAction;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\ConsultationSenderRole;
use App\Enums\ConsultationSignalType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Telemedicine\StoreConsultationMessageRequest;
use App\Http\Requests\Telemedicine\StoreConsultationNotesRequest;
use App\Http\Requests\Telemedicine\StoreConsultationSignalRequest;
use App\Http\Resources\Telemedicine\ConsultationMessageResource;
use App\Http\Resources\Telemedicine\ConsultationNoteResource;
use App\Http\Resources\Telemedicine\ConsultationResource;
use App\Http\Resources\Telemedicine\ConsultationSignalResource;
use App\Http\Responses\ApiResponse;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TelemedicineController extends Controller
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function waitingRoom(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Consultation::class);

        $companyId = $this->tenantService->activeCompanyId();
        $branchId = $this->tenantService->activeBranchId();

        $appointments = Appointment::query()
            ->where('company_id', $companyId)
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('type', AppointmentType::Telemedicine)
            ->whereDate('appointment_date', now()->toDateString())
            ->whereIn('status', [AppointmentStatus::Scheduled, AppointmentStatus::CheckedIn, AppointmentStatus::InProgress])
            ->with(['patient', 'doctor', 'consultation'])
            ->orderBy('start_at')
            ->get();

        return ApiResponse::success($appointments->map(fn (Appointment $appointment): array => [
            'appointment_uuid' => $appointment->uuid,
            'appointment_number' => $appointment->appointment_number,
            'start_at' => $appointment->start_at,
            'reason' => $appointment->reason,
            'status' => $appointment->status->value,
            'patient' => [
                'uuid' => $appointment->patient->uuid,
                'name' => $appointment->patient->name,
                'name_ar' => $appointment->patient->name_ar,
                'blood_type' => $appointment->patient->blood_type,
                'date_of_birth' => $appointment->patient->date_of_birth?->toDateString(),
            ],
            'doctor' => [
                'uuid' => $appointment->doctor->uuid,
                'name' => $appointment->doctor->name,
                'name_ar' => $appointment->doctor->name_ar,
            ],
            'consultation' => $appointment->consultation !== null ? [
                'uuid' => $appointment->consultation->uuid,
                'status' => $appointment->consultation->status->value,
                'started_at' => $appointment->consultation->started_at?->toIso8601String(),
            ] : null,
        ])->values());
    }

    public function start(Request $request, string $appointmentUuid): JsonResponse
    {
        $this->authorize('manage', Consultation::class);

        $companyId = $this->tenantService->activeCompanyId();
        $appointment = Appointment::query()
            ->where('uuid', $appointmentUuid)
            ->where('company_id', $companyId)
            ->firstOrFail();

        $consultation = app(StartConsultationAction::class)->execute($appointment, $request->user());
        $consultation->load(['appointment', 'doctor', 'patient']);

        return ApiResponse::success(new ConsultationResource($consultation));
    }

    public function end(Request $request, string $uuid): JsonResponse
    {
        $this->authorize('manage', Consultation::class);

        $consultation = $this->findConsultation($uuid);
        $consultation = app(EndConsultationAction::class)->execute($consultation);
        $consultation->load(['appointment', 'doctor', 'patient']);

        return ApiResponse::success(new ConsultationResource($consultation));
    }

    public function indexMessages(Request $request, string $uuid): JsonResponse
    {
        $this->authorize('view', Consultation::class);

        $consultation = $this->findConsultation($uuid);
        $messages = $consultation->messages()
            ->with('senderUser:id,name')
            ->where('id', '>', $request->integer('after_id', 0))
            ->orderBy('id')
            ->limit(200)
            ->get();

        return ApiResponse::success(ConsultationMessageResource::collection($messages));
    }

    public function storeMessage(StoreConsultationMessageRequest $request, string $uuid): JsonResponse
    {
        $this->authorize('manage', Consultation::class);

        $consultation = $this->findConsultation($uuid);
        $message = app(SendConsultationMessageAction::class)->execute(
            $consultation,
            ConsultationSenderRole::Doctor,
            $request->user(),
            $request->validated('body'),
        );
        $message->load('senderUser:id,name');

        return ApiResponse::success(new ConsultationMessageResource($message), null, Response::HTTP_CREATED);
    }

    public function indexSignals(Request $request, string $uuid): JsonResponse
    {
        $this->authorize('view', Consultation::class);

        $consultation = $this->findConsultation($uuid);
        $signals = $consultation->signals()
            ->where('sender_role', '!=', ConsultationSenderRole::Doctor->value)
            ->where('id', '>', $request->integer('after_id', 0))
            ->orderBy('id')
            ->limit(200)
            ->get();

        return ApiResponse::success(ConsultationSignalResource::collection($signals));
    }

    public function showNotes(Request $request, string $uuid): JsonResponse
    {
        $this->authorize('view', Consultation::class);

        $consultation = $this->findConsultation($uuid);
        $encounter = app(SaveConsultationNotesAction::class)->show($consultation);

        return ApiResponse::success(new ConsultationNoteResource($encounter));
    }

    public function storeNotes(StoreConsultationNotesRequest $request, string $uuid): JsonResponse
    {
        $this->authorize('manage', Consultation::class);

        $consultation = $this->findConsultation($uuid);
        $encounter = app(SaveConsultationNotesAction::class)->save(
            $consultation,
            $request->validated(),
            $request->user(),
        );

        return ApiResponse::success(new ConsultationNoteResource($encounter));
    }

    public function storeSignal(StoreConsultationSignalRequest $request, string $uuid): JsonResponse
    {
        $this->authorize('manage', Consultation::class);

        $consultation = $this->findConsultation($uuid);
        $signal = app(RelayConsultationSignalAction::class)->execute(
            $consultation,
            ConsultationSenderRole::Doctor,
            $request->user(),
            ConsultationSignalType::from($request->validated('type')),
            $request->validated('payload'),
        );

        return ApiResponse::success(new ConsultationSignalResource($signal), null, Response::HTTP_CREATED);
    }

    private function findConsultation(string $uuid): Consultation
    {
        $companyId = $this->tenantService->activeCompanyId();

        return Consultation::query()
            ->where('uuid', $uuid)
            ->where('company_id', $companyId)
            ->firstOrFail();
    }
}
