<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Enums\DispensingStatus;
use App\Enums\PrescriptionStatus;
use App\Enums\StockMovementType;
use App\Events\Pharmacy\MedicationDispensed;
use App\Exceptions\Billing\NonPositiveAmountException;
use App\Exceptions\Pharmacy\InsufficientStockException;
use App\Exceptions\Pharmacy\InvalidDispensingException;
use App\Exceptions\Pharmacy\InvalidPrescriptionTransitionException;
use App\Models\Dispensing;
use App\Models\DispensingItem;
use App\Models\MedicationBatch;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DispenseMedicationAction
{
    public function __construct(private readonly DocumentNumberService $numbers) {}

    /**
     * Dispense prescribed items using FEFO (first-expiry-first-out) across
     * non-expired batches of the dispensing branch. Stock rows are locked for
     * update and can never go negative.
     *
     * @param  array<int, array{prescription_item_id: int, quantity_dispensed: float}>  $items
     */
    public function execute(
        Prescription $prescription,
        int $branchId,
        array $items,
        User $user,
        bool $controlledAuthorized = false,
        ?string $notes = null,
    ): Dispensing {
        if ($prescription->status !== PrescriptionStatus::Active) {
            throw new InvalidPrescriptionTransitionException('Only active prescriptions can be dispensed.');
        }

        if (count($items) === 0) {
            throw new InvalidDispensingException('At least one dispensing line is required.');
        }

        return DB::transaction(function () use ($prescription, $branchId, $items, $user, $controlledAuthorized, $notes): Dispensing {
            $dispensing = Dispensing::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $prescription->company_id,
                'branch_id' => $branchId,
                'prescription_id' => $prescription->id,
                'dispensing_number' => $this->numbers->generate('DSP', 'dispensings'),
                'status' => DispensingStatus::Completed,
                'dispensed_at' => now(),
                'dispensed_by' => $user->id,
                'notes' => $notes,
            ]);

            $allFullyDispensed = true;
            $anyDispensed = false;

            foreach ($items as $line) {
                /** @var PrescriptionItem $prescriptionItem */
                $prescriptionItem = $prescription->items()->findOrFail($line['prescription_item_id']);

                $quantityDispensed = round((float) $line['quantity_dispensed'], 3);

                if ($quantityDispensed <= 0) {
                    throw new NonPositiveAmountException('Dispensed quantity must be greater than zero.');
                }

                $alreadyDispensed = (float) DispensingItem::query()
                    ->whereHas('dispensing', fn ($q) => $q->where('prescription_id', $prescription->id))
                    ->where('prescription_item_id', $prescriptionItem->id)
                    ->sum('quantity_dispensed');

                $remaining = round((float) $prescriptionItem->quantity - $alreadyDispensed, 3);

                if ($quantityDispensed > $remaining + 0.001) {
                    throw new InvalidDispensingException('Dispensed quantity exceeds the prescribed quantity.');
                }

                $medication = $prescriptionItem->medication;

                if ($medication->controlled_substance && ! $controlledAuthorized) {
                    throw new InvalidDispensingException('Dispensing a controlled substance requires authorization.');
                }

                $toDispense = $quantityDispensed;

                $batches = MedicationBatch::query()
                    ->where('branch_id', $branchId)
                    ->where('medication_id', $medication->id)
                    ->where('quantity_available', '>', 0)
                    ->where('expiry_date', '>=', now()->toDateString())
                    ->orderBy('expiry_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($batches as $batch) {
                    if ($toDispense <= 0.0001) {
                        break;
                    }

                    $available = (float) $batch->quantity_available;
                    $take = min($available, $toDispense);

                    $batch->update(['quantity_available' => (string) round($available - $take, 3)]);

                    DispensingItem::query()->create([
                        'dispensing_id' => $dispensing->id,
                        'prescription_item_id' => $prescriptionItem->id,
                        'medication_batch_id' => $batch->id,
                        'quantity_dispensed' => (string) round($take, 3),
                    ]);

                    StockMovement::query()->create([
                        'uuid' => (string) Str::uuid(),
                        'company_id' => $prescription->company_id,
                        'branch_id' => $branchId,
                        'medication_id' => $medication->id,
                        'medication_batch_id' => $batch->id,
                        'type' => StockMovementType::Dispense,
                        'quantity' => (string) round(-$take, 3),
                        'reference_type' => 'dispensing',
                        'reference_id' => $dispensing->id,
                        'performed_by' => $user->id,
                        'occurred_at' => now(),
                        'reason' => 'Dispensed against prescription '.$prescription->prescription_number,
                    ]);

                    $toDispense = round($toDispense - $take, 3);
                }

                if ($toDispense > 0.0001) {
                    throw new InsufficientStockException('Insufficient available stock for '.$medication->generic_name.'.');
                }

                if ($quantityDispensed < $remaining) {
                    $allFullyDispensed = false;
                } else {
                    $anyDispensed = true;
                }
            }

            $dispensing->update([
                'status' => $allFullyDispensed && $anyDispensed
                    ? DispensingStatus::Completed
                    : DispensingStatus::Partial,
            ]);

            $prescriptionId = $prescription->id;
            $fullyDispensed = PrescriptionItem::query()
                ->where('prescription_id', $prescriptionId)
                ->get()
                ->every(function (PrescriptionItem $item) use ($prescriptionId): bool {
                    $dispensed = (float) DispensingItem::query()
                        ->whereHas('dispensing', fn ($q) => $q->where('prescription_id', $prescriptionId))
                        ->where('prescription_item_id', $item->id)
                        ->sum('quantity_dispensed');

                    return $dispensed >= (float) $item->quantity - 0.001;
                });

            if ($fullyDispensed) {
                $prescription->update(['status' => PrescriptionStatus::Completed]);
            }

            $controlled = $prescription->items()->with('medication')->get()
                ->contains(fn (PrescriptionItem $item): bool => $item->medication->controlled_substance);

            event(new MedicationDispensed($dispensing->fresh(), $user, $controlled));

            return $dispensing->fresh();
        });
    }
}
