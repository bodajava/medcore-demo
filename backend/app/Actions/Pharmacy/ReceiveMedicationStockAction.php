<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Enums\StockMovementType;
use App\Exceptions\Billing\NonPositiveAmountException;
use App\Exceptions\Pharmacy\ExpiredBatchException;
use App\Models\Medication;
use App\Models\MedicationBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReceiveMedicationStockAction
{
    /**
     * @param  array{
     *     branch_id: int,
     *     batch_number: string,
     *     expiry_date: string,
     *     quantity: int|float,
     *     unit_cost?: string|float|null,
     *     supplier?: string|null,
     *     received_at?: string|null,
     * }  $data
     */
    public function execute(Medication $medication, array $data, User $user): MedicationBatch
    {
        $quantity = (float) $data['quantity'];

        if ($quantity <= 0) {
            throw new NonPositiveAmountException('Received quantity must be greater than zero.');
        }

        if ($data['expiry_date'] < now()->toDateString()) {
            throw new ExpiredBatchException('Cannot receive an already expired batch.');
        }

        return DB::transaction(function () use ($medication, $data, $quantity, $user): MedicationBatch {
            $batch = MedicationBatch::query()
                ->where('company_id', $medication->company_id)
                ->where('branch_id', $data['branch_id'])
                ->where('medication_id', $medication->id)
                ->where('batch_number', $data['batch_number'])
                ->where('expiry_date', $data['expiry_date'])
                ->lockForUpdate()
                ->first();

            if ($batch === null) {
                $batch = MedicationBatch::query()->create([
                    'company_id' => $medication->company_id,
                    'branch_id' => $data['branch_id'],
                    'medication_id' => $medication->id,
                    'batch_number' => $data['batch_number'],
                    'expiry_date' => $data['expiry_date'],
                    'quantity_received' => (string) $quantity,
                    'quantity_available' => (string) $quantity,
                    'unit_cost' => $data['unit_cost'] ?? null,
                    'supplier' => $data['supplier'] ?? null,
                    'received_at' => $data['received_at'] ?? now(),
                ]);
            } else {
                $batch->update([
                    'quantity_received' => (string) round((float) $batch->quantity_received + $quantity, 3),
                    'quantity_available' => (string) round((float) $batch->quantity_available + $quantity, 3),
                    'unit_cost' => $data['unit_cost'] ?? $batch->unit_cost,
                    'supplier' => $data['supplier'] ?? $batch->supplier,
                ]);
            }

            StockMovement::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $medication->company_id,
                'branch_id' => $data['branch_id'],
                'medication_id' => $medication->id,
                'medication_batch_id' => $batch->id,
                'type' => StockMovementType::Receive,
                'quantity' => (string) $quantity,
                'reference_type' => 'purchase',
                'reference_id' => $batch->id,
                'performed_by' => $user->id,
                'occurred_at' => now(),
                'reason' => 'Stock received',
            ]);

            return $batch->fresh();
        });
    }
}
