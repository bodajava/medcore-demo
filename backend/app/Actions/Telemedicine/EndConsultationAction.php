<?php

declare(strict_types=1);

namespace App\Actions\Telemedicine;

use App\Enums\ConsultationStatus;
use App\Models\Consultation;

class EndConsultationAction
{
    public function execute(Consultation $consultation): Consultation
    {
        if ($consultation->status !== ConsultationStatus::Ended) {
            $consultation->status = ConsultationStatus::Ended;
            $consultation->ended_at = now();
            $consultation->save();
        }

        return $consultation;
    }
}
