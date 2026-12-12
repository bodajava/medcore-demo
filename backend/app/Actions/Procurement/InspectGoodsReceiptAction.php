<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\GoodsReceiptStatus;
use App\Exceptions\Procurement\InvalidGoodsReceiptTransitionException;
use App\Models\GoodsReceipt;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Support\MoneyMath;
use Illuminate\Support\Facades\DB;

class InspectGoodsReceiptAction
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * Inspect a received goods receipt and decide accepted/rejected
     * quantities per line. Rejected quantities never enter stock.
     *
     * @param  array<int, array{line_id: int, accepted_quantity: string|float, rejected_quantity?: string|float|null, rejection_reason?: string|null}>  $inspections
     */
    public function execute(GoodsReceipt $receipt, array $inspections, User $user): GoodsReceipt
    {
        if ($receipt->status !== GoodsReceiptStatus::Draft) {
            throw new InvalidGoodsReceiptTransitionException('Only draft goods receipts can be inspected.');
        }

        return DB::transaction(function () use ($receipt, $inspections, $user): GoodsReceipt {
            $totalRejected = 0;
            $inspectedCount = 0;

            foreach ($receipt->lines()->lockForUpdate()->get() as $line) {
                $inspection = null;

                foreach ($inspections as $item) {
                    if ((int) $item['line_id'] === $line->id) {
                        $inspection = $item;

                        break;
                    }
                }

                if ($inspection === null) {
                    throw new InvalidGoodsReceiptTransitionException("No inspection decision provided for line {$line->id}.");
                }

                $accepted = (string) $inspection['accepted_quantity'];
                $rejected = (string) ($inspection['rejected_quantity'] ?? MoneyMath::sub($line->received_quantity, $accepted, 3));

                if (MoneyMath::compare(MoneyMath::add($accepted, $rejected, 3), $line->received_quantity) !== 0) {
                    throw new InvalidGoodsReceiptTransitionException(
                        "Accepted + rejected quantities for line {$line->id} must equal the received quantity.",
                    );
                }

                if (MoneyMath::isNegative($accepted, 3) || MoneyMath::isNegative($rejected, 3)) {
                    throw new InvalidGoodsReceiptTransitionException('Quantities cannot be negative.');
                }

                $line->update([
                    'accepted_quantity' => $accepted,
                    'rejected_quantity' => $rejected,
                    'rejection_reason' => MoneyMath::compare($rejected, '0', 3) > 0
                        ? ($inspection['rejection_reason'] ?? null)
                        : $line->rejection_reason,
                ]);

                if (MoneyMath::compare($rejected, '0', 3) > 0) {
                    $totalRejected++;
                }

                $inspectedCount++;
            }

            $status = match (true) {
                $inspectedCount === 0 => throw new InvalidGoodsReceiptTransitionException('A goods receipt must have at least one line.'),
                $totalRejected === $inspectedCount => GoodsReceiptStatus::Rejected->value,
                $totalRejected > 0 => GoodsReceiptStatus::PartiallyAccepted->value,
                default => GoodsReceiptStatus::Accepted->value,
            };

            $receipt->update(['status' => $status]);

            $this->audit->record($user, 'goods_receipt.inspected', 'goods_receipt', $receipt->id, $receipt->uuid, [
                'number' => $receipt->receipt_number,
                'status' => $status,
            ]);

            return $receipt->fresh();
        });
    }
}
