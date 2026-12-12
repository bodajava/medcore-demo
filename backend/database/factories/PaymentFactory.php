<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => null,
            'invoice_id' => Invoice::factory(),
            'payment_number' => 'PAY-'.$this->faker->unique()->randomNumber(6),
            'amount' => '50.00',
            'method' => PaymentMethod::Cash,
            'status' => PaymentStatus::Completed,
            'paid_at' => now(),
            'reference' => null,
            'received_by' => User::factory(),
            'notes' => null,
        ];
    }
}
