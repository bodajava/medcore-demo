<?php

declare(strict_types=1);

namespace App\Actions\Telemedicine;

use App\Enums\ConsultationSenderRole;
use App\Enums\ConsultationSignalType;
use App\Enums\ConsultationStatus;
use App\Exceptions\Telemedicine\ConsultationEndedException;
use App\Models\Consultation;
use App\Models\ConsultationSignal;
use App\Models\User;

class RelayConsultationSignalAction
{
    public function execute(Consultation $consultation, ConsultationSenderRole $role, User $user, ConsultationSignalType $type, array $payload): ConsultationSignal
    {
        if ($consultation->status === ConsultationStatus::Ended) {
            throw new ConsultationEndedException;
        }

        return ConsultationSignal::query()->create([
            'company_id' => $consultation->company_id,
            'consultation_id' => $consultation->id,
            'sender_user_id' => $user->id,
            'sender_role' => $role,
            'type' => $type,
            'payload' => $payload,
        ]);
    }
}
