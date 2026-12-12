<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\Company;
use App\Models\InventoryBalance;
use App\Models\InventoryItem;
use App\Models\Warehouse;
use App\Support\MoneyMath;

/**
 * Inventory valuation at weighted-average cost derived from the lot ledger.
 */
final class InventoryValuationService
{
    /**
     * Total valuation of the available (+reserved+quarantined) stock of an
     * item inside a warehouse, at lot unit costs.
     */
    public function itemValueInWarehouse(InventoryItem $item, Warehouse $warehouse): string
    {
        return $item->lots()
            ->where('warehouse_id', $warehouse->id)
            ->get()
            ->reduce(function (string $carry, $lot): string {
                $usable = MoneyMath::add(
                    MoneyMath::add($lot->available_quantity, $lot->reserved_quantity, 3),
                    $lot->quarantined_quantity,
                    3,
                );

                return MoneyMath::add($carry, MoneyMath::mul($usable, $lot->unit_cost, 2), 2);
            }, '0');
    }

    /**
     * Total valuation of all stock in a warehouse.
     */
    public function warehouseValue(Warehouse $warehouse): string
    {
        $total = '0';

        foreach ($warehouse->balances()->get() as $balance) {
            $total = MoneyMath::add($total, MoneyMath::mul($balance->on_hand, $balance->average_cost, 2), 2);
        }

        return $total;
    }

    /**
     * Company-wide inventory valuation.
     *
     * @return array<int, array{warehouse_id: int, item_id: int, quantity: string, value: string}>
     */
    public function companyValuation(Company $company): array
    {
        $rows = [];

        foreach ($company->id ? InventoryBalance::query()->where('company_id', $company->id)->get() : [] as $balance) {
            $rows[] = [
                'warehouse_id' => $balance->warehouse_id,
                'item_id' => $balance->inventory_item_id,
                'quantity' => (string) $balance->on_hand,
                'value' => MoneyMath::mul($balance->on_hand, $balance->average_cost, 2),
            ];
        }

        return $rows;
    }
}
