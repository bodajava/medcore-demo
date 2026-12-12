<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PriorityLevel;
use App\Enums\RequisitionStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\PurchaseRequisition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PurchaseRequisitionFactory extends Factory
{
    protected $model = PurchaseRequisition::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => Branch::factory(),
            'requisition_number' => 'REQ-'.$this->faker->unique()->randomNumber(6),
            'requested_by' => User::factory(),
            'priority' => PriorityLevel::Normal,
            'status' => RequisitionStatus::Draft,
        ];
    }
}
