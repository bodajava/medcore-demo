<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\StockTransferStatus;
use App\Exceptions\Inventory\CrossCompanyTransferException;
use App\Exceptions\Inventory\NonPositiveQuantityException;
use App\Models\Company;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Audit\AuditService;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransferStockAction
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * Create a stock transfer request between two warehouses of the same
     * company. Cross-company transfers are forbidden.
     *
     * @param  array{
     *     notes?: string|null,
     *     lines: array<int, array{inventory_item_id: int, inventory_lot_id?: int|null, requested_quantity: string|float}>,
     * }  $data
     */
    public function execute(
        Warehouse $source,
        Warehouse $destination,
        Company $company,
        array $data,
        User $user,
    ): StockTransfer {
        if ($source->company_id !== $company->id || $destination->company_id !== $company->id) {
            throw new CrossCompanyTransferException;
        }

        if ($source->id === $destination->id) {
            throw new CrossCompanyTransferException('Cannot transfer stock to the same warehouse.');
        }

        foreach ($data['lines'] as $line) {
            if ((float) $line['requested_quantity'] <= 0) {
                throw new NonPositiveQuantityException;
            }
        }

        return DB::transaction(function () use ($source, $destination, $company, $data, $user): StockTransfer {
            $transfer = StockTransfer::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $company->id,
                'source_warehouse_id' => $source->id,
                'destination_warehouse_id' => $destination->id,
                'transfer_number' => $this->numbers->generate('TR', 'stock_transfers'),
                'requested_by' => $user->id,
                'status' => StockTransferStatus::Requested->value,
                'requested_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['lines'] as $line) {
                $transfer->lines()->create([
                    'inventory_item_id' => $line['inventory_item_id'],
                    'inventory_lot_id' => $line['inventory_lot_id'] ?? null,
                    'requested_quantity' => (string) $line['requested_quantity'],
                    'shipped_quantity' => '0',
                    'received_quantity' => '0',
                ]);
            }

            $this->audit->record($user, 'stock_transfer.requested', 'stock_transfer', $transfer->id, $transfer->uuid, [
                'number' => $transfer->transfer_number,
                'source' => $source->code,
                'destination' => $destination->code,
            ]);

            return $transfer->load('lines.inventoryItem');
        });
    }
}
