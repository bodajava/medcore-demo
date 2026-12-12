<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Enums\StockMovementType;
use App\Exceptions\Pharmacy\InsufficientStockException;
use App\Models\MedicationBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdjustStockAction
{
    /**
     * Applies a signed quantity adjustment to a batch. Positive restores stock
     * (return), negative removes it (adjustment loss, expiry write-off).
     *
     * @param  array{
     *     type: StockMovementType,
     *     quantity: float,
     *     reason?: string|null,
     * }  $data
     */
    public function execute(MedicationBatch $batch, array $data, User $user): MedicationBatch
    {
        if (! in_array($data['type'], [StockMovementType::Adjust, StockMovementType::Return, StockMovementType::Expire], true)) {
            throw new \InvalidArgumentException('Unsupported stock adjustment type.');
        }

        $quantity = round((float) $data['quantity'], 3);

        return DB::transaction(function () use ($batch, $data, $quantity, $user): MedicationBatch {
            /** @var MedicationBatch $locked */
            $locked = MedicationBatch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();

            $newAvailable = round((float) $locked->quantity_available + $quantity, 3);

            if ($newAvailable < 0) {
                throw new InsufficientStockException('Adjustment would leave a negative stock level.');
            }

            $locked->update(['quantity_available' => (string) $newAvailable]);

            StockMovement::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $locked->company_id,
                'branch_id' => $locked->branch_id,
                'medication_id' => $locked->medication_id,
                'medication_batch_id' => $locked->id,
                'type' => $data['type'],
                'quantity' => (string) $quantity,
                'performed_by' => $user->id,
                'occurred_at' => now(),
                'reason' => $data['reason'] ?? null,
            ]);

            return $locked->fresh();
        });
    }
}
