<?php

declare(strict_types=1);

namespace App\Actions\Admissions;

use App\Exceptions\Admissions\AdmissionNotActiveException;
use App\Exceptions\Admissions\BedCrossTenantException;
use App\Exceptions\Admissions\BedNotAvailableException;
use App\Exceptions\Admissions\InvalidBedTransferException;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\BedAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransferPatientAction
{
    public function execute(
        Admission $admission,
        Bed $newBed,
        User $actor,
        int $companyId,
        ?int $branchId,
        ?string $reason = null
    ): BedAssignment {
        return DB::transaction(function () use ($admission, $newBed, $actor, $companyId, $branchId, $reason) {
            if ($admission->company_id !== $companyId || ! in_array($admission->status, ['admitted', 'transferred'], true)) {
                throw new AdmissionNotActiveException;
            }

            if ($newBed->company_id !== $companyId || ($branchId !== null && $newBed->branch_id !== null && $newBed->branch_id !== $branchId)) {
                throw new BedCrossTenantException;
            }

            $currentAssignment = BedAssignment::where('admission_id', $admission->id)
                ->whereNull('released_at')
                ->lockForUpdate()
                ->first();

            if ($currentAssignment !== null && $currentAssignment->bed_id === $newBed->id) {
                throw new InvalidBedTransferException('Patient is already assigned to this bed.');
            }

            $lockedNewBed = Bed::where('id', $newBed->id)->lockForUpdate()->first();
            if ($lockedNewBed->status !== 'available') {
                throw new BedNotAvailableException;
            }

            $now = now();

            if ($currentAssignment !== null) {
                $currentAssignment->update(['released_at' => $now]);
                $oldBed = Bed::find($currentAssignment->bed_id);
                if ($oldBed) {
                    $oldBed->update(['status' => 'available', 'current_admission_id' => null]);
                }
            }

            $transferAssignment = BedAssignment::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'admission_id' => $admission->id,
                'bed_id' => $lockedNewBed->id,
                'assigned_at' => $now,
                'assignment_type' => 'transfer',
                'reason' => $reason ?? 'Patient transfer',
                'assigned_by' => $actor->id,
            ]);

            $lockedNewBed->update([
                'status' => 'occupied',
                'current_admission_id' => $admission->id,
            ]);

            $admission->update(['status' => 'transferred']);

            return $transferAssignment;
        });
    }
}
