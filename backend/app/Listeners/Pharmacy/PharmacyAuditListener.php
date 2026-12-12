<?php

declare(strict_types=1);

namespace App\Listeners\Pharmacy;

use App\Events\Pharmacy\MedicationDispensed;
use App\Events\Pharmacy\StockAdjusted;
use App\Services\Audit\AuditService;

class PharmacyAuditListener
{
    public function __construct(private readonly AuditService $audit) {}

    public function onMedicationDispensed(MedicationDispensed $event): void
    {
        $this->audit->record(
            $event->user,
            'pharmacy.dispensed',
            'dispensing',
            $event->dispensing->id,
            $event->dispensing->uuid,
            [
                'dispensing_number' => $event->dispensing->dispensing_number,
                'prescription_uuid' => $event->dispensing->prescription->uuid,
                'controlled' => $event->controlled,
            ],
        );
    }

    public function onStockAdjusted(StockAdjusted $event): void
    {
        $this->audit->record(
            $event->user,
            'pharmacy.stock_adjusted',
            'stock_movement',
            $event->movement->id,
            $event->movement->uuid,
            ['type' => $event->movement->type->value, 'medication_uuid' => $event->movement->medication->uuid],
        );
    }
}
