<?php

declare(strict_types=1);

namespace App\Services\Clinical;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;

class AppointmentConflictService
{
    private const CONFLICTING_STATUSES = [AppointmentStatus::Scheduled, AppointmentStatus::Waiting, AppointmentStatus::InProgress, AppointmentStatus::CheckedIn];

    public function checkForConflicts(array $data, ?int $excludeId = null): ?array
    {
        $doctorId = $data['doctor_id'] ?? null;
        $patientId = $data['patient_id'] ?? null;
        $date = $data['appointment_date'] ?? null;
        $startAt = $data['start_at'] ?? null;
        $endAt = $data['end_at'] ?? null;
        if (! $doctorId || ! $patientId || ! $date || ! $startAt || ! $endAt) {
            return null;
        }
        if ($startAt >= $endAt) {
            return [['type' => 'time_invalid', 'message' => 'start_at must be before end_at']];
        }
        $conflicting = [self::CONFLICTING_STATUSES[0], self::CONFLICTING_STATUSES[1], self::CONFLICTING_STATUSES[2], self::CONFLICTING_STATUSES[3]];
        $query = Appointment::query()
            ->whereDate('appointment_date', $date)
            ->whereIn('status', $conflicting);
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }
        $doctorConflict = (clone $query)->where('doctor_id', $doctorId)
            ->where(function ($q) use ($startAt, $endAt) {
                $q->where('start_at', '<', $endAt)
                    ->where('end_at', '>', $startAt);
            })->exists();
        if ($doctorConflict) {
            return [['type' => 'doctor_conflict', 'message' => 'Doctor has a conflicting appointment.']];
        }
        $patientConflict = (clone $query)->where('patient_id', $patientId)
            ->where(function ($q) use ($startAt, $endAt) {
                $q->where('start_at', '<', $endAt)
                    ->where('end_at', '>', $startAt);
            })->exists();
        if ($patientConflict) {
            return [['type' => 'patient_conflict', 'message' => 'Patient has a conflicting appointment.']];
        }

        return null;
    }
}
