<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\RequisitionLineStatus;
use App\Enums\RequisitionStatus;
use App\Exceptions\Procurement\InvalidRequisitionTransitionException;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;

class ApprovePurchaseRequisitionAction
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * Approve (or reject) a submitted requisition. Lines can be approved
     * individually; when some lines are reduced or rejected the requisition
     * becomes partially_approved. Rejecting every line rejects the document.
     *
     * @param  array<int, array{line_id: int, approved_quantity: string|float}>  $approvals
     */
    public function execute(PurchaseRequisition $requisition, array $approvals, User $user, ?string $rejectionReason = null): PurchaseRequisition
    {
        if (! in_array($requisition->status, [RequisitionStatus::Submitted, RequisitionStatus::PendingApproval], true)) {
            throw new InvalidRequisitionTransitionException('Only submitted requisitions can be approved.');
        }

        if ($approvals === []) {
            throw new InvalidRequisitionTransitionException('Approval requires at least one line decision.');
        }

        return DB::transaction(function () use ($requisition, $approvals, $user, $rejectionReason): PurchaseRequisition {
            $approvedCount = 0;
            $rejectedCount = 0;
            $reducedCount = 0;
            $totalLines = $requisition->lines()->count();

            foreach ($requisition->lines()->lockForUpdate()->get() as $line) {
                $decision = null;

                foreach ($approvals as $approval) {
                    if ((int) $approval['line_id'] === $line->id) {
                        $decision = $approval;

                        break;
                    }
                }

                if ($decision === null) {
                    throw new InvalidRequisitionTransitionException("No decision provided for line {$line->id}.");
                }

                $approvedQty = (string) $decision['approved_quantity'];

                if ((float) $approvedQty <= 0) {
                    $line->update(['approved_quantity' => null, 'status' => RequisitionLineStatus::Rejected->value]);
                    $rejectedCount++;

                    continue;
                }

                $line->update([
                    'approved_quantity' => $approvedQty,
                    'status' => (float) $approvedQty < (float) $line->requested_quantity
                        ? RequisitionLineStatus::PartiallyApproved->value
                        : RequisitionLineStatus::Approved->value,
                ]);

                if ((float) $approvedQty < (float) $line->requested_quantity) {
                    $reducedCount++;
                }

                $approvedCount++;
            }

            $status = match (true) {
                $approvedCount === 0 => RequisitionStatus::Rejected->value,
                $rejectedCount > 0 || $reducedCount > 0 => RequisitionStatus::PartiallyApproved->value,
                $approvedCount === $totalLines => RequisitionStatus::Approved->value,
                default => RequisitionStatus::Approved->value,
            };

            $requisition->update([
                'status' => $status,
                'approved_at' => now(),
                'approved_by' => $user->id,
                'rejection_reason' => $status === RequisitionStatus::Rejected->value ? ($rejectionReason ?? 'Rejected by approver') : null,
            ]);

            $this->audit->record($user, 'requisition.approved', 'purchase_requisition', $requisition->id, $requisition->uuid, [
                'number' => $requisition->requisition_number,
                'status' => $status,
            ]);

            return $requisition->fresh();
        });
    }
}
