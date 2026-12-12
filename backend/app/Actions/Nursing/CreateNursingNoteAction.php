<?php

declare(strict_types=1);

namespace App\Actions\Nursing;

use App\Exceptions\Admissions\AdmissionNotActiveException;
use App\Models\Admission;
use App\Models\NursingNote;
use App\Models\User;

class CreateNursingNoteAction
{
    public function execute(
        Admission $admission,
        User $actor,
        int $companyId,
        ?int $branchId,
        string $noteType,
        string $content,
        ?\DateTimeInterface $recordedAt = null
    ): NursingNote {
        if ($admission->company_id !== $companyId || ! in_array($admission->status, ['admitted', 'transferred'], true)) {
            throw new AdmissionNotActiveException('Cannot add nursing notes for a discharged or inactive admission.');
        }

        return NursingNote::create([
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'admission_id' => $admission->id,
            'patient_id' => $admission->patient_id,
            'author_id' => $actor->id,
            'note_type' => $noteType,
            'content' => $content,
            'recorded_at' => $recordedAt ?? now(),
        ]);
    }
}
