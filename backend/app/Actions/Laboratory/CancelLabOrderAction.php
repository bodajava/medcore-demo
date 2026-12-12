<?php

declare(strict_types=1);

namespace App\Actions\Laboratory;

use App\Enums\LabOrderStatus;
use App\Exceptions\Laboratory\InvalidLabTransitionException;
use App\Models\LabOrder;

class CancelLabOrderAction
{
    public function execute(LabOrder $order, string $reason): LabOrder
    {
        if (! in_array($order->status, [LabOrderStatus::Ordered, LabOrderStatus::Collected], true)) {
            throw new InvalidLabTransitionException('Only ordered or collected lab orders can be cancelled.');
        }

        $order->update([
            'status' => LabOrderStatus::Cancelled,
            'clinical_notes' => trim(($order->clinical_notes ?? '')."\nCancelled: ".$reason),
        ]);

        return $order->fresh();
    }
}
