<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'user_id' => User::factory(),
            'action' => 'invoice.issued',
            'entity_type' => 'invoice',
            'entity_id' => $this->faker->numberBetween(1, 9999),
            'entity_uuid' => null,
            'metadata' => null,
            'ip' => $this->faker->ipv4(),
        ];
    }
}
