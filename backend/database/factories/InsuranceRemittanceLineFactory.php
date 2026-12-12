<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\InsuranceClaim;
use App\Models\InsuranceRemittance;
use App\Models\InsuranceRemittanceLine;
use Illuminate\Database\Eloquent\Factories\Factory;

class InsuranceRemittanceLineFactory extends Factory
{
    protected $model = InsuranceRemittanceLine::class;

    public function definition(): array
    {
        return [
            'remittance_id' => InsuranceRemittance::factory(),
            'insurance_claim_id' => InsuranceClaim::factory(),
            'insurance_claim_line_id' => null,
            'paid_amount' => '100.00',
            'adjustment_amount' => '0.00',
            'patient_responsibility' => '0.00',
            'adjustment_code' => null,
            'adjustment_reason' => null,
        ];
    }
}
