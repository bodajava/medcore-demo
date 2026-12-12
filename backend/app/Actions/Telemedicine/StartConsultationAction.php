<?php

declare(strict_types=1);

namespace App\Actions\Telemedicine;

use App\Enums\AppointmentType;
use App\Enums\ConsultationStatus;
use App\Exceptions\Telemedicine\InvalidAppointmentTypeException;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StartConsultationAction
{
    public function execute(Appointment $appointment, User $user): Consultation
    {
        if ($appointment->type !== AppointmentType::Telemedicine) {
            throw new InvalidAppointmentTypeException;
        }

        return DB::transaction(function () use ($appointment, $user) {
            $consultation = Consultation::query()
                ->where('appointment_id', $appointment->id)
                ->lockForUpdate()
                ->first();

            if (! $consultation instanceof Consultation) {
                $consultation = Consultation::query()->create([
                    'company_id' => $appointment->company_id,
                    'branch_id' => $appointment->branch_id,
                    'appointment_id' => $appointment->id,
                    'doctor_id' => $appointment->doctor_id,
                    'patient_id' => $appointment->patient_id,
                    'status' => ConsultationStatus::Waiting,
                    'created_by' => $user->id,
                ]);
            }

            if ($consultation->status !== ConsultationStatus::Active) {
                $consultation->status = ConsultationStatus::Active;
                $consultation->started_at ??= now();
                $consultation->save();
            }

            return $consultation;
        });
    }
}
