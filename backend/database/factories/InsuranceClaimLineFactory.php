<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InsuranceClaimLineStatus;
use App\Models\InsuranceClaim;
use App\Models\InsuranceClaimLine;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InsuranceClaimLineFactory extends Factory
{
    protected $model = InsuranceClaimLine::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'insurance_claim_id' => InsuranceClaim::factory(),
            'invoice_item_id' => null,
            'encounter_diagnosis_id' => null,
            'encounter_procedure_id' => null,
            'service_code' => 'SVC-'.$this->faker->unique()->randomNumber(4),
            'description' => $this->faker->words(3, true),
            'quantity' => 1,
            'unit_price' => '100.00',
            'claimed_amount' => '100.00',
            'approved_amount' => null,
            'denied_amount' => null,
            'patient_responsibility' => null,
            'status' => InsuranceClaimLineStatus::Pending,
            'denial_code' => null,
            'denial_reason' => null,
        ];
    }
}
