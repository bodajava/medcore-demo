<?php

declare(strict_types=1);

namespace App\Actions\Admissions;

use App\Exceptions\Admissions\AdmissionNotActiveException;
use App\Exceptions\Admissions\BedCrossTenantException;
use App\Exceptions\Admissions\BedNotAvailableException;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\BedAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AssignBedAction
{
    public function execute(
        Admission $admission,
        Bed $bed,
        User $actor,
        int $companyId,
        ?int $branchId,
        ?string $reason = null
    ): BedAssignment {
        return DB::transaction(function () use ($admission, $bed, $actor, $companyId, $branchId, $reason) {
            if ($admission->company_id !== $companyId || ! in_array($admission->status, ['admitted', 'transferred'], true)) {
                throw new AdmissionNotActiveException;
            }

            if ($bed->company_id !== $companyId || ($branchId !== null && $bed->branch_id !== null && $bed->branch_id !== $branchId)) {
                throw new BedCrossTenantException;
            }

            $lockedBed = Bed::where('id', $bed->id)->lockForUpdate()->first();
            if ($lockedBed->status !== 'available') {
                throw new BedNotAvailableException;
            }

            // Close existing assignment if present
            $activeAssignment = BedAssignment::where('admission_id', $admission->id)
                ->whereNull('released_at')
                ->lockForUpdate()
                ->first();

            if ($activeAssignment !== null) {
                $activeAssignment->update(['released_at' => now()]);
                $oldBed = Bed::find($activeAssignment->bed_id);
                if ($oldBed) {
                    $oldBed->update(['status' => 'available', 'current_admission_id' => null]);
                }
            }

            $newAssignment = BedAssignment::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'admission_id' => $admission->id,
                'bed_id' => $lockedBed->id,
                'assigned_at' => now(),
                'assignment_type' => 'admission',
                'reason' => $reason ?? 'Bed assignment',
                'assigned_by' => $actor->id,
            ]);

            $lockedBed->update([
                'status' => 'occupied',
                'current_admission_id' => $admission->id,
            ]);

            return $newAssignment;
        });
    }
}
