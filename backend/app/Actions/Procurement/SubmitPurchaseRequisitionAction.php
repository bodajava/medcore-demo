<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\RequisitionStatus;
use App\Exceptions\Procurement\InvalidRequisitionTransitionException;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Services\Audit\AuditService;

class SubmitPurchaseRequisitionAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(PurchaseRequisition $requisition, User $user): PurchaseRequisition
    {
        if ($requisition->status !== RequisitionStatus::Draft) {
            throw new InvalidRequisitionTransitionException('Only draft requisitions can be submitted.');
        }

        if ($requisition->lines()->count() === 0) {
            throw new InvalidRequisitionTransitionException('A requisition must have at least one line to be submitted.');
        }

        $requisition->update([
            'status' => RequisitionStatus::PendingApproval->value,
            'submitted_at' => now(),
        ]);

        $this->audit->record($user, 'requisition.submitted', 'purchase_requisition', $requisition->id, $requisition->uuid, [
            'number' => $requisition->requisition_number,
        ]);

        return $requisition->fresh();
    }
}
