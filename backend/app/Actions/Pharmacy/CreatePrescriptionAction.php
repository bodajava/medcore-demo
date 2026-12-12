<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Enums\PrescriptionStatus;
use App\Exceptions\Billing\NonPositiveAmountException;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatePrescriptionAction
{
    public function __construct(private readonly DocumentNumberService $numbers) {}

    /**
     * @param  array{
     *     company_id: int,
     *     branch_id?: int|null,
     *     patient_id: int,
     *     doctor_id?: int|null,
     *     appointment_id?: int|null,
     *     prescribed_at?: string|null,
     *     notes?: string|null,
     *     items: non-empty-array<int, array{
     *         medication_id: int,
     *         dose?: string|null,
     *         route?: string|null,
     *         frequency?: string|null,
     *         duration?: string|null,
     *         quantity: int,
     *         instructions?: string|null,
     *         substitution_allowed?: bool,
     *     }>
     * }  $data
     */
    public function execute(array $data, User $user): Prescription
    {
        return DB::transaction(function () use ($data, $user): Prescription {
            $prescription = Prescription::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $data['company_id'],
                'branch_id' => $data['branch_id'] ?? null,
                'patient_id' => $data['patient_id'],
                'doctor_id' => $data['doctor_id'] ?? null,
                'appointment_id' => $data['appointment_id'] ?? null,
                'prescription_number' => $this->numbers->generate('RX', 'prescriptions'),
                'status' => PrescriptionStatus::Active,
                'prescribed_at' => $data['prescribed_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            foreach ($data['items'] as $item) {
                if ((int) $item['quantity'] < 1) {
                    throw new NonPositiveAmountException('Prescription item quantity must be at least 1.');
                }

                PrescriptionItem::query()->create([
                    'prescription_id' => $prescription->id,
                    'medication_id' => $item['medication_id'],
                    'dose' => $item['dose'] ?? null,
                    'route' => $item['route'] ?? null,
                    'frequency' => $item['frequency'] ?? null,
                    'duration' => $item['duration'] ?? null,
                    'quantity' => (int) $item['quantity'],
                    'instructions' => $item['instructions'] ?? null,
                    'substitution_allowed' => $item['substitution_allowed'] ?? false,
                ]);
            }

            return $prescription->fresh();
        });
    }
}
