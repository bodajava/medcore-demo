<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\InventoryMovementType;
use App\Enums\SupplierReturnStatus;
use App\Exceptions\Procurement\InvalidSupplierReturnTransitionException;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Inventory\InventoryAvailabilityService;
use App\Services\Inventory\InventoryUnitConverter;
use App\Services\Procurement\ProcurementAccountingService;
use Illuminate\Support\Facades\DB;

class PostSupplierReturnAction
{
    public function __construct(
        private readonly InventoryAvailabilityService $availability,
        private readonly ProcurementAccountingService $accounting,
        private readonly AuditService $audit,
    ) {}

    /**
     * Credit a shipped supplier return: stock is removed from the ledger at
     * lot cost (FEFO/FIFO) and the reversal is recorded in accounting.
     * Missing accounting configuration raises ACCOUNTING_CONFIGURATION_REQUIRED
     * and rolls back the stock changes.
     */
    public function execute(SupplierReturn $return, User $user): SupplierReturn
    {
        if ($return->status !== SupplierReturnStatus::Shipped) {
            throw new InvalidSupplierReturnTransitionException('Only shipped supplier returns can be credited.');
        }

        return DB::transaction(function () use ($return, $user): SupplierReturn {
            $return = $return->fresh();
            $warehouse = $return->warehouse;

            foreach ($return->lines()->with('inventoryItem')->lockForUpdate()->get() as $line) {
                $item = $line->inventoryItem;
                $baseQty = InventoryUnitConverter::toBase($line->quantity, $item->conversion_factor);

                $this->availability->consume(
                    $item,
                    $warehouse,
                    $baseQty,
                    $user,
                    InventoryMovementType::ReturnToSupplier->value,
                    'supplier_return',
                    $return->id,
                    'Supplier return '.$return->return_number,
                );
            }

            $this->accounting->postSupplierReturn($return, $user);

            $return->update(['status' => SupplierReturnStatus::Credited->value]);

            $this->audit->record($user, 'supplier_return.credited', 'supplier_return', $return->id, $return->uuid, [
                'number' => $return->return_number,
                'amount' => $return->total_amount,
            ]);

            return $return->fresh(['lines.inventoryItem']);
        });
    }
}
