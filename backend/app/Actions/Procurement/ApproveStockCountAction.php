<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\StockCountStatus;
use App\Exceptions\Procurement\InvalidStockCountTransitionException;
use App\Models\StockCount;
use App\Models\User;
use App\Services\Audit\AuditService;

class ApproveStockCountAction
{
    public function __construct(private readonly AuditService $audit) {}

    public function execute(StockCount $count, User $user): StockCount
    {
        if ($count->status !== StockCountStatus::Submitted) {
            throw new InvalidStockCountTransitionException('Only submitted stock counts can be approved.');
        }

        $count->update([
            'status' => StockCountStatus::Approved->value,
            'approved_by' => $user->id,
        ]);

        $this->audit->record($user, 'stock_count.approved', 'stock_count', $count->id, $count->uuid, [
            'number' => $count->count_number,
        ]);

        return $count->fresh();
    }
}
