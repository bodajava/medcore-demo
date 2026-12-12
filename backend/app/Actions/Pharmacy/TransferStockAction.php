<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Enums\StockMovementType;
use App\Exceptions\Billing\NonPositiveAmountException;
use App\Exceptions\Pharmacy\InsufficientStockException;
use App\Models\Branch;
use App\Models\MedicationBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransferStockAction
{
    /**
     * Move stock of a single batch from one branch to another.
     */
    public function execute(MedicationBatch $batch, Branch $toBranch, float $quantity, User $user): void
    {
        if ($quantity <= 0) {
            throw new NonPositiveAmountException('Transfer quantity must be greater than zero.');
        }

        if ($toBranch->id === $batch->branch_id) {
            throw new NonPositiveAmountException('Cannot transfer stock to the same branch.');
        }

        DB::transaction(function () use ($batch, $toBranch, $quantity, $user): void {
            /** @var MedicationBatch $locked */
            $locked = MedicationBatch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();

            $newSource = round((float) $locked->quantity_available - $quantity, 3);

            if ($newSource < 0) {
                throw new InsufficientStockException('Source batch has insufficient stock for transfer.');
            }

            $locked->update(['quantity_available' => (string) $newSource]);

            $destination = MedicationBatch::query()
                ->where('company_id', $locked->company_id)
                ->where('branch_id', $toBranch->id)
                ->where('medication_id', $locked->medication_id)
                ->where('batch_number', $locked->batch_number)
                ->where('expiry_date', $locked->expiry_date)
                ->lockForUpdate()
                ->first();

            if ($destination === null) {
                $destination = MedicationBatch::query()->create([
                    'company_id' => $locked->company_id,
                    'branch_id' => $toBranch->id,
                    'medication_id' => $locked->medication_id,
                    'batch_number' => $locked->batch_number,
                    'expiry_date' => $locked->expiry_date,
                    'quantity_received' => (string) $quantity,
                    'quantity_available' => (string) $quantity,
                    'unit_cost' => $locked->unit_cost,
                    'supplier' => $locked->supplier,
                    'received_at' => now(),
                ]);
            } else {
                $destination->update([
                    'quantity_received' => (string) round((float) $destination->quantity_received + $quantity, 3),
                    'quantity_available' => (string) round((float) $destination->quantity_available + $quantity, 3),
                ]);
            }

            StockMovement::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $locked->company_id,
                'branch_id' => $locked->branch_id,
                'medication_id' => $locked->medication_id,
                'medication_batch_id' => $locked->id,
                'type' => StockMovementType::Transfer,
                'quantity' => (string) -$quantity,
                'performed_by' => $user->id,
                'occurred_at' => now(),
                'reason' => 'Inter-branch transfer',
            ]);

            StockMovement::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $locked->company_id,
                'branch_id' => $toBranch->id,
                'medication_id' => $locked->medication_id,
                'medication_batch_id' => $destination->id,
                'type' => StockMovementType::Transfer,
                'quantity' => (string) $quantity,
                'performed_by' => $user->id,
                'occurred_at' => now(),
                'reason' => 'Inter-branch transfer',
            ]);
        });
    }
}
