<?php

declare(strict_types=1);

namespace App\Actions\Admissions;

use App\Exceptions\Admissions\AdmissionNotActiveException;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\BedAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DischargePatientAction
{
    public function execute(
        Admission $admission,
        User $actor,
        int $companyId,
        ?string $notes = null
    ): Admission {
        return DB::transaction(function () use ($admission, $actor, $companyId, $notes) {
            if ($admission->company_id !== $companyId || ! in_array($admission->status, ['admitted', 'transferred'], true)) {
                throw new AdmissionNotActiveException('Admission is already discharged or cancelled.');
            }

            $now = now();

            $currentAssignment = BedAssignment::where('admission_id', $admission->id)
                ->whereNull('released_at')
                ->lockForUpdate()
                ->first();

            if ($currentAssignment !== null) {
                $currentAssignment->update(['released_at' => $now]);
                $bed = Bed::find($currentAssignment->bed_id);
                if ($bed) {
                    $bed->update([
                        'status' => 'available',
                        'current_admission_id' => null,
                    ]);
                }
            }

            $admission->update([
                'status' => 'discharged',
                'discharged_at' => $now,
                'discharged_by' => $actor->id,
                'notes' => $notes ? trim($admission->notes."\nDischarge Note: ".$notes) : $admission->notes,
            ]);

            return $admission;
        });
    }
}
