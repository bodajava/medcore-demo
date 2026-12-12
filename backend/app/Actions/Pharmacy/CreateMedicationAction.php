<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Enums\MedicationStatus;
use App\Models\Medication;
use App\Models\User;
use Illuminate\Support\Str;

class CreateMedicationAction
{
    /**
     * @param  array{
     *     company_id: int,
     *     sku: string,
     *     generic_name: string,
     *     brand_name?: string|null,
     *     name_ar?: string|null,
     *     dosage_form?: string|null,
     *     strength?: string|null,
     *     unit?: string|null,
     *     barcode?: string|null,
     *     requires_prescription?: bool,
     *     controlled_substance?: bool,
     *     reorder_level?: int,
     * }  $data
     */
    public function execute(array $data, User $user): Medication
    {
        return Medication::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $data['company_id'],
            'sku' => $data['sku'],
            'generic_name' => $data['generic_name'],
            'brand_name' => $data['brand_name'] ?? null,
            'name_ar' => $data['name_ar'] ?? null,
            'dosage_form' => $data['dosage_form'] ?? null,
            'strength' => $data['strength'] ?? null,
            'unit' => $data['unit'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'requires_prescription' => $data['requires_prescription'] ?? true,
            'controlled_substance' => $data['controlled_substance'] ?? false,
            'reorder_level' => $data['reorder_level'] ?? 10,
            'status' => MedicationStatus::Active,
        ]);
    }
}
