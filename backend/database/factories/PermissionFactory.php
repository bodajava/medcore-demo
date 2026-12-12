<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

class PermissionFactory extends Factory
{
    protected $model = Permission::class;

    public function definition(): array
    {
        $module = $this->faker->randomElement(['users', 'roles', 'branches', 'settings']);
        $action = $this->faker->randomElement(['view', 'create', 'update', 'delete']);

        return [
            'code' => $module.'.'.$action,
            'name' => ucfirst($action).' '.ucfirst($module),
            'module' => $module,
            'description' => $this->faker->sentence(),
        ];
    }
}
