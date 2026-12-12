<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Branch;
use App\Models\BranchAccess;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BranchAccessFactory extends Factory
{
    protected $model = BranchAccess::class;

    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'user_id' => User::factory(),
            'is_default' => false,
        ];
    }
}
