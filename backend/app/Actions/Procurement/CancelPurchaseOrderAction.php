<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\PurchaseOrderStatus;
use App\Exceptions\Procurement\InvalidPurchaseOrderTransitionException;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Audit\AuditService;

class CancelPurchaseOrderAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(PurchaseOrder $order, User $user): PurchaseOrder
    {
        if (! in_array($order->status, [PurchaseOrderStatus::Draft, PurchaseOrderStatus::PendingApproval], true)) {
            throw new InvalidPurchaseOrderTransitionException('A purchase order with received or invoiced quantities cannot be cancelled; use the revision workflow instead.');
        }

        $order->update(['status' => PurchaseOrderStatus::Cancelled->value]);

        $this->audit->record($user, 'purchase_order.cancelled', 'purchase_order', $order->id, $order->uuid, [
            'number' => $order->purchase_order_number,
        ]);

        return $order->fresh();
    }
}
