<?php

declare(strict_types=1);

namespace App\Actions\Nursing;

use App\Exceptions\Admissions\AdmissionNotActiveException;
use App\Models\Admission;
use App\Models\NursingVital;
use App\Models\User;

class RecordVitalsAction
{
    public function execute(
        Admission $admission,
        User $actor,
        int $companyId,
        ?int $branchId,
        array $vitalsData
    ): NursingVital {
        if ($admission->company_id !== $companyId || ! in_array($admission->status, ['admitted', 'transferred'], true)) {
            throw new AdmissionNotActiveException('Cannot record vitals for a discharged or inactive admission.');
        }

        return NursingVital::create([
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'admission_id' => $admission->id,
            'patient_id' => $admission->patient_id,
            'recorded_by' => $actor->id,
            'recorded_at' => $vitalsData['recorded_at'] ?? now(),
            'temperature' => $vitalsData['temperature'] ?? null,
            'pulse' => $vitalsData['pulse'] ?? null,
            'respiratory_rate' => $vitalsData['respiratory_rate'] ?? null,
            'systolic_bp' => $vitalsData['systolic_bp'] ?? null,
            'diastolic_bp' => $vitalsData['diastolic_bp'] ?? null,
            'oxygen_saturation' => $vitalsData['oxygen_saturation'] ?? null,
            'blood_glucose' => $vitalsData['blood_glucose'] ?? null,
            'weight' => $vitalsData['weight'] ?? null,
            'height' => $vitalsData['height'] ?? null,
            'pain_score' => $vitalsData['pain_score'] ?? null,
            'notes' => $vitalsData['notes'] ?? null,
        ]);
    }
}
