<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => Company::factory(),
            'branch_id' => null,
            'patient_id' => Patient::factory(),
            'appointment_id' => null,
            'invoice_number' => 'INV-'.$this->faker->unique()->randomNumber(6),
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'status' => InvoiceStatus::Draft,
            'currency' => 'USD',
            'subtotal' => '100.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'total_amount' => '100.00',
            'paid_amount' => '0.00',
            'balance_amount' => '100.00',
            'notes' => null,
            'created_by' => User::factory(),
        ];
    }

    public function issued(): static
    {
        return $this->state(fn (array $a) => [
            'status' => InvoiceStatus::Issued,
            'issued_at' => now(),
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $a) => [
            'status' => InvoiceStatus::Paid,
            'issued_at' => now(),
            'paid_amount' => $a['total_amount'],
            'balance_amount' => '0.00',
        ]);
    }
}
