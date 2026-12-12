<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InsuranceClaimStatus;
use App\Enums\InsuranceClaimType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\InsuranceClaim;
use App\Models\Invoice;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InsuranceClaimFactory extends Factory
{
    protected $model = InsuranceClaim::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'patient_id' => Patient::factory(),
            'invoice_id' => Invoice::factory(),
            'claim_number' => 'CLM-'.$this->faker->unique()->randomNumber(6),
            'provider' => $this->faker->company(),
            'policy_number' => null,
            'status' => InsuranceClaimStatus::Draft,
            'submitted_amount' => '100.00',
            'approved_amount' => null,
            'rejected_amount' => null,
            'total_claimed' => '100.00',
            'total_approved' => null,
            'total_denied' => null,
            'total_paid' => '0.00',
            'patient_responsibility' => null,
            'claim_type' => InsuranceClaimType::Professional,
            'version' => 1,
            'submitted_at' => null,
            'processed_at' => null,
            'adjudicated_at' => null,
            'closed_at' => null,
            'rejection_reason' => null,
        ];
    }
}
