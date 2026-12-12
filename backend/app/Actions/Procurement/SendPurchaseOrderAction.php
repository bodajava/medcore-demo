<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\PurchaseOrderStatus;
use App\Exceptions\Procurement\InvalidPurchaseOrderTransitionException;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Audit\AuditService;

class SendPurchaseOrderAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(PurchaseOrder $order, User $user): PurchaseOrder
    {
        if ($order->status !== PurchaseOrderStatus::Approved) {
            throw new InvalidPurchaseOrderTransitionException('Only approved purchase orders can be sent to the supplier.');
        }

        $order->update([
            'status' => PurchaseOrderStatus::Sent->value,
            'sent_at' => now(),
            'ordered_at' => $order->ordered_at ?? now()->toDateString(),
        ]);

        $this->audit->record($user, 'purchase_order.sent', 'purchase_order', $order->id, $order->uuid, [
            'number' => $order->purchase_order_number,
        ]);

        return $order->fresh();
    }
}
