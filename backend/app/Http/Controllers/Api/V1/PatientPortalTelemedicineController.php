<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Telemedicine\RelayConsultationSignalAction;
use App\Actions\Telemedicine\SendConsultationMessageAction;
use App\Enums\ConsultationSenderRole;
use App\Enums\ConsultationSignalType;
use App\Enums\ConsultationStatus;
use App\Exceptions\Telemedicine\ConsultationNotActiveException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Telemedicine\StoreConsultationMessageRequest;
use App\Http\Requests\Telemedicine\StoreConsultationSignalRequest;
use App\Http\Resources\Telemedicine\ConsultationMessageResource;
use App\Http\Resources\Telemedicine\ConsultationResource;
use App\Http\Resources\Telemedicine\ConsultationSignalResource;
use App\Http\Responses\ApiResponse;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PatientPortalTelemedicineController extends Controller
{
    public function show(Request $request, string $appointmentUuid): JsonResponse
    {
        $patient = $this->currentPatient($request);

        $appointment = Appointment::query()
            ->where('uuid', $appointmentUuid)
            ->where('patient_id', $patient->id)
            ->firstOrFail();

        $consultation = Consultation::query()
            ->where('appointment_id', $appointment->id)
            ->with(['appointment', 'doctor', 'patient'])
            ->first();

        if (! $consultation instanceof Consultation || $consultation->status === ConsultationStatus::Waiting) {
            throw new ConsultationNotActiveException;
        }

        return ApiResponse::success(new ConsultationResource($consultation));
    }

    public function indexMessages(Request $request, string $uuid): JsonResponse
    {
        $consultation = $this->findOwnConsultation($request, $uuid);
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
        $consultation = $this->findOwnConsultation($request, $uuid);
        $message = app(SendConsultationMessageAction::class)->execute(
            $consultation,
            ConsultationSenderRole::Patient,
            $request->user(),
            $request->validated('body'),
        );
        $message->load('senderUser:id,name');

        return ApiResponse::success(new ConsultationMessageResource($message), null, Response::HTTP_CREATED);
    }

    public function indexSignals(Request $request, string $uuid): JsonResponse
    {
        $consultation = $this->findOwnConsultation($request, $uuid);
        $signals = $consultation->signals()
            ->where('sender_role', '!=', ConsultationSenderRole::Patient->value)
            ->where('id', '>', $request->integer('after_id', 0))
            ->orderBy('id')
            ->limit(200)
            ->get();

        return ApiResponse::success(ConsultationSignalResource::collection($signals));
    }

    public function storeSignal(StoreConsultationSignalRequest $request, string $uuid): JsonResponse
    {
        $consultation = $this->findOwnConsultation($request, $uuid);
        $signal = app(RelayConsultationSignalAction::class)->execute(
            $consultation,
            ConsultationSenderRole::Patient,
            $request->user(),
            ConsultationSignalType::from($request->validated('type')),
            $request->validated('payload'),
        );

        return ApiResponse::success(new ConsultationSignalResource($signal), null, Response::HTTP_CREATED);
    }

    private function currentPatient(Request $request): Patient
    {
        return Patient::query()
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }

    private function findOwnConsultation(Request $request, string $uuid): Consultation
    {
        $patient = $this->currentPatient($request);

        $consultation = Consultation::query()
            ->where('uuid', $uuid)
            ->where('patient_id', $patient->id)
            ->firstOrFail();

        if ($consultation->status === ConsultationStatus::Waiting) {
            throw new ConsultationNotActiveException;
        }

        return $consultation;
    }
}
