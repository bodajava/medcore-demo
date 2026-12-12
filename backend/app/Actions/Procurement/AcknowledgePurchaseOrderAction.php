<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\PurchaseOrderStatus;
use App\Exceptions\Procurement\InvalidPurchaseOrderTransitionException;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Audit\AuditService;

class AcknowledgePurchaseOrderAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(PurchaseOrder $order, User $user): PurchaseOrder
    {
        if ($order->status !== PurchaseOrderStatus::Sent) {
            throw new InvalidPurchaseOrderTransitionException('Only sent purchase orders can be acknowledged.');
        }

        $order->update(['status' => PurchaseOrderStatus::Acknowledged->value]);

        $this->audit->record($user, 'purchase_order.acknowledged', 'purchase_order', $order->id, $order->uuid, [
            'number' => $order->purchase_order_number,
        ]);

        return $order->fresh();
    }
}
