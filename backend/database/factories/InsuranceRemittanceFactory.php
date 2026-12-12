<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RemittanceStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\InsurancePayer;
use App\Models\InsuranceRemittance;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InsuranceRemittanceFactory extends Factory
{
    protected $model = InsuranceRemittance::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'payer_id' => InsurancePayer::factory(),
            'remittance_number' => 'REM-'.$this->faker->unique()->randomNumber(6),
            'received_at' => now(),
            'total_amount' => '100.00',
            'unapplied_amount' => '100.00',
            'status' => RemittanceStatus::Received,
            'reference' => null,
            'recorded_by' => null,
        ];
    }
}
