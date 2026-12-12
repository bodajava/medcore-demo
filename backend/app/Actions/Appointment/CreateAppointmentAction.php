<?php

declare(strict_types=1);

namespace App\Actions\Appointment;

use App\Exceptions\Clinical\AppointmentConflictException;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Clinical\AppointmentConflictService;
use App\Services\Tenant\TenantService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateAppointmentAction
{
    public function __construct(
        private readonly TenantService $tenantService,
        private readonly AppointmentConflictService $conflictService,
    ) {}

    public function execute(array $data, User $user): Appointment
    {
        $companyId = $this->tenantService->activeCompanyId();

        return DB::transaction(function () use ($data, $companyId, $user) {
            $data['company_id'] = $companyId;
            $data['uuid'] = (string) Str::uuid();
            $data['created_by'] = $user->id;
            if (! isset($data['appointment_number'])) {
                $last = Appointment::withTrashed()->where('company_id', $companyId)->max('id') ?? 0;
                $data['appointment_number'] = 'APT-'.str_pad((string) ($last + 1), 6, '0', STR_PAD_LEFT);
            }
            $conflict = $this->conflictService->checkForConflicts($data);
            if ($conflict !== null) {
                throw new AppointmentConflictException(
                    'Appointment conflict detected.',
                    null,
                    $conflict,
                );
            }

            return Appointment::query()->create($data);
        });
    }
}
