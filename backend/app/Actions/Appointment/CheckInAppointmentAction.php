<?php

declare(strict_types=1);

namespace App\Actions\Appointment;

use App\Enums\AppointmentStatus;
use App\Exceptions\Clinical\InvalidAppointmentTransitionException;
use App\Exceptions\Tenant\TenantAccessDeniedException;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Tenant\TenantService;
use Illuminate\Support\Facades\DB;

class CheckInAppointmentAction
{
    public function __construct(private readonly TenantService $tenantService) {}

    public function execute(Appointment $appointment, User $user): Appointment
    {
        if ($appointment->company_id !== $this->tenantService->activeCompanyId()) {
            throw new TenantAccessDeniedException;
        }

        return DB::transaction(function () use ($appointment) {
            if (! in_array($appointment->status, [AppointmentStatus::Scheduled, AppointmentStatus::Waiting])) {
                throw new InvalidAppointmentTransitionException('Cannot check in an appointment that is not scheduled or waiting.');
            }
            $appointment->update([
                'status' => AppointmentStatus::CheckedIn,
                'checked_in_at' => now(),
            ]);

            return $appointment->fresh();
        });
    }
}
