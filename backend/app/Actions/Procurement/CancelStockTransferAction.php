<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\StockTransferStatus;
use App\Exceptions\Procurement\InvalidStockTransferTransitionException;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\Audit\AuditService;

class CancelStockTransferAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(StockTransfer $transfer, User $user): StockTransfer
    {
        if (! in_array($transfer->status, [
            StockTransferStatus::Requested,
            StockTransferStatus::Approved,
        ], true)) {
            throw new InvalidStockTransferTransitionException('Only requested or approved stock transfers can be cancelled.');
        }

        $transfer->update(['status' => StockTransferStatus::Cancelled->value]);

        $this->audit->record($user, 'stock_transfer.cancelled', 'stock_transfer', $transfer->id, $transfer->uuid, [
            'number' => $transfer->transfer_number,
        ]);

        return $transfer->fresh();
    }
}
