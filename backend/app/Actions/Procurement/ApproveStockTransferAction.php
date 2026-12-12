<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\StockTransferStatus;
use App\Exceptions\Procurement\InvalidStockTransferTransitionException;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\Audit\AuditService;

class ApproveStockTransferAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(StockTransfer $transfer, User $user): StockTransfer
    {
        if ($transfer->status !== StockTransferStatus::Requested) {
            throw new InvalidStockTransferTransitionException('Only requested stock transfers can be approved.');
        }

        $transfer->update([
            'status' => StockTransferStatus::Approved->value,
            'approved_by' => $user->id,
        ]);

        $this->audit->record($user, 'stock_transfer.approved', 'stock_transfer', $transfer->id, $transfer->uuid, [
            'number' => $transfer->transfer_number,
        ]);

        return $transfer->fresh();
    }
}
