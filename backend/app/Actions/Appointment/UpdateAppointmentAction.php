<?php

declare(strict_types=1);

namespace App\Actions\Appointment;

use App\Exceptions\Clinical\AppointmentConflictException;
use App\Exceptions\Tenant\TenantAccessDeniedException;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Clinical\AppointmentConflictService;
use App\Services\Tenant\TenantService;
use Illuminate\Support\Facades\DB;

class UpdateAppointmentAction
{
    public function __construct(
        private readonly AppointmentConflictService $conflictService,
        private readonly TenantService $tenantService,
    ) {}

    public function execute(Appointment $appointment, array $data, User $user): Appointment
    {
        if ($appointment->company_id !== $this->tenantService->activeCompanyId()) {
            throw new TenantAccessDeniedException;
        }

        return DB::transaction(function () use ($appointment, $data) {
            $checkData = array_merge($appointment->toArray(), $data);
            $conflict = $this->conflictService->checkForConflicts($checkData, $appointment->id);
            if ($conflict !== null) {
                throw new AppointmentConflictException('Appointment conflict detected.', null, $conflict);
            }
            $appointment->update($data);

            return $appointment->fresh();
        });
    }
}
