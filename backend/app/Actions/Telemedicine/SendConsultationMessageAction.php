<?php

declare(strict_types=1);

namespace App\Actions\Telemedicine;

use App\Enums\ConsultationSenderRole;
use App\Enums\ConsultationStatus;
use App\Exceptions\Telemedicine\ConsultationEndedException;
use App\Models\Consultation;
use App\Models\ConsultationMessage;
use App\Models\User;

class SendConsultationMessageAction
{
    public function execute(Consultation $consultation, ConsultationSenderRole $role, User $user, string $body): ConsultationMessage
    {
        if ($consultation->status === ConsultationStatus::Ended) {
            throw new ConsultationEndedException;
        }

        return ConsultationMessage::query()->create([
            'company_id' => $consultation->company_id,
            'consultation_id' => $consultation->id,
            'sender_user_id' => $user->id,
            'sender_role' => $role,
            'body' => $body,
        ]);
    }
}
