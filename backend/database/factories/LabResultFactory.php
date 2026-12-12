<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LabResultFlag;
use App\Models\LabOrderItem;
use App\Models\LabResult;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LabResultFactory extends Factory
{
    protected $model = LabResult::class;

    public function definition(): array
    {
        return [
            'lab_order_item_id' => LabOrderItem::factory(),
            'parameter' => $this->faker->word(),
            'value' => (string) $this->faker->randomFloat(1, 1, 100),
            'numeric_value' => (string) $this->faker->randomFloat(1, 1, 100),
            'unit' => $this->faker->randomElement(['mg/dL', 'g/L']),
            'reference_low' => '0.00',
            'reference_high' => '100.00',
            'flag' => LabResultFlag::Normal,
            'notes' => null,
            'entered_by' => User::factory(),
            'verified_by' => null,
            'verified_at' => null,
            'is_amended' => false,
            'supersedes_result_id' => null,
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (array $a) => [
            'verified_by' => User::factory(),
            'verified_at' => now(),
        ]);
    }

    public function critical(): static
    {
        return $this->state(fn (array $a) => ['flag' => LabResultFlag::Critical]);
    }
}
