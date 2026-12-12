<?php

declare(strict_types=1);

namespace App\Actions\Nursing;

use App\Exceptions\Admissions\AdmissionNotActiveException;
use App\Models\Admission;
use App\Models\CarePlan;
use App\Models\User;

class CreateCarePlanAction
{
    public function execute(
        Admission $admission,
        User $actor,
        int $companyId,
        ?int $branchId,
        array $data
    ): CarePlan {
        if ($admission->company_id !== $companyId || ! in_array($admission->status, ['admitted', 'transferred'], true)) {
            throw new AdmissionNotActiveException('Cannot create care plan for an inactive admission.');
        }

        return CarePlan::create([
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'admission_id' => $admission->id,
            'patient_id' => $admission->patient_id,
            'title' => $data['title'],
            'diagnosis_or_problem' => $data['diagnosis_or_problem'],
            'goal' => $data['goal'],
            'interventions' => $data['interventions'],
            'status' => 'active',
            'started_at' => $data['started_at'] ?? now(),
            'created_by' => $actor->id,
        ]);
    }
}
