<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\PurchaseOrderStatus;
use App\Exceptions\Procurement\InvalidPurchaseOrderTransitionException;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Audit\AuditService;

class ApprovePurchaseOrderAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(PurchaseOrder $order, User $user): PurchaseOrder
    {
        if (! in_array($order->status, [PurchaseOrderStatus::Draft, PurchaseOrderStatus::PendingApproval], true)) {
            throw new InvalidPurchaseOrderTransitionException('Only draft purchase orders can be approved.');
        }

        if ($order->lines()->count() === 0) {
            throw new InvalidPurchaseOrderTransitionException('A purchase order must have at least one line.');
        }

        $order->update([
            'status' => PurchaseOrderStatus::Approved->value,
            'approved_at' => now(),
            'approved_by' => $user->id,
        ]);

        $this->audit->record($user, 'purchase_order.approved', 'purchase_order', $order->id, $order->uuid, [
            'number' => $order->purchase_order_number,
        ]);

        return $order->fresh();
    }
}
