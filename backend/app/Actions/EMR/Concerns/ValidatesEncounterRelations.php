<?php

declare(strict_types=1);

namespace App\Actions\EMR\Concerns;

use App\Exceptions\Clinical\EMR\EncounterPatientMismatchException;
use App\Exceptions\Clinical\EMR\EncounterTenantMismatchException;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;

trait ValidatesEncounterRelations
{
    private function ensurePatientInCompany(Patient $patient, int $companyId): void
    {
        if ($patient->company_id !== $companyId) {
            throw new EncounterTenantMismatchException('The patient does not belong to the active tenant.');
        }
    }

    private function ensureDoctorInCompany(?Doctor $doctor, int $companyId): void
    {
        if ($doctor !== null && $doctor->company_id !== $companyId) {
            throw new EncounterTenantMismatchException('The doctor does not belong to the active tenant.');
        }
    }

    private function ensureAppointmentMatchesPatient(?Appointment $appointment, int $patientId): void
    {
        if ($appointment !== null && (int) $appointment->patient_id !== $patientId) {
            throw new EncounterPatientMismatchException('The appointment does not belong to this patient.');
        }
    }

    private function ensureAdmissionMatchesPatient(?Admission $admission, int $patientId): void
    {
        if ($admission !== null && (int) $admission->patient_id !== $patientId) {
            throw new EncounterPatientMismatchException('The admission does not belong to this patient.');
        }
    }
}
