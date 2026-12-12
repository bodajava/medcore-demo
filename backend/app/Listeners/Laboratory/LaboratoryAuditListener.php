<?php

declare(strict_types=1);

namespace App\Listeners\Laboratory;

use App\Events\Laboratory\LabResultAmended;
use App\Events\Laboratory\LabResultVerified;
use App\Services\Audit\AuditService;

class LaboratoryAuditListener
{
    public function __construct(private readonly AuditService $audit) {}

    public function onResultVerified(LabResultVerified $event): void
    {
        $this->audit->record(
            $event->user,
            'lab.result_verified',
            'lab_result',
            $event->labResult->id,
            null,
            ['parameter' => $event->labResult->parameter, 'critical' => $event->critical],
        );
    }

    public function onResultAmended(LabResultAmended $event): void
    {
        $this->audit->record(
            $event->user,
            'lab.result_amended',
            'lab_result',
            $event->amended->id,
            null,
            ['parameter' => $event->amended->parameter],
        );
    }
}
