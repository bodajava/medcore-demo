<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\CompanyMembership;
use App\Models\CompanyUserRole;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyUserRoleFactory extends Factory
{
    protected $model = CompanyUserRole::class;

    public function definition(): array
    {
        return [
            'company_user_id' => CompanyMembership::factory(),
            'role_id' => Role::factory(),
        ];
    }
}
