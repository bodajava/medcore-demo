<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Exceptions\Billing\NonPositiveAmountException;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateInvoiceAction
{
    public function __construct(private readonly DocumentNumberService $numbers) {}

    /**
     * @param  array{
     *     company_id: int,
     *     patient_id: int,
     *     branch_id?: int|null,
     *     appointment_id?: int|null,
     *     issue_date?: string|null,
     *     due_date?: string|null,
     *     currency?: string,
     *     notes?: string|null,
     *     items: non-empty-array<int, array{
     *         description: string,
     *         item_type?: string,
     *         quantity: int,
     *         unit_price: string|float,
     *         discount_amount?: string|float,
     *         tax_rate?: string|float,
     *     }>
     * }  $data
     */
    public function execute(array $data, User $user): Invoice
    {
        if (count($data['items']) === 0) {
            throw new NonPositiveAmountException('An invoice must contain at least one line item.');
        }

        return DB::transaction(function () use ($data, $user): Invoice {
            $subtotal = 0.0;
            $taxTotal = 0.0;
            $discountTotal = 0.0;
            $total = 0.0;

            $lines = [];

            foreach ($data['items'] as $item) {
                $unitPrice = (float) $item['unit_price'];
                $quantity = (int) $item['quantity'];
                $taxRate = (float) ($item['tax_rate'] ?? 0);
                $discount = (float) ($item['discount_amount'] ?? 0);

                if ($unitPrice < 0 || $taxRate < 0 || $discount < 0) {
                    throw new NonPositiveAmountException('Line item amounts must not be negative.');
                }
                if ($quantity < 1) {
                    throw new NonPositiveAmountException('Line item quantity must be at least 1.');
                }

                $lineSubtotal = round($unitPrice * $quantity, 2);
                $lineTax = round($lineSubtotal * ($taxRate / 100), 2);
                $lineTotal = round($lineSubtotal + $lineTax - $discount, 2);

                if ($lineTotal < 0) {
                    throw new NonPositiveAmountException('Discount exceeds the line item total.');
                }

                $subtotal += $lineSubtotal;
                $taxTotal += $lineTax;
                $discountTotal += $discount;
                $total += $lineTotal;

                $lines[] = [
                    'item_type' => InvoiceItemType::from($item['item_type'] ?? InvoiceItemType::Other->value),
                    'code' => null,
                    'description' => $item['description'],
                    'quantity' => $quantity,
                    'unit_price' => (string) round($unitPrice, 2),
                    'discount_amount' => (string) round($discount, 2),
                    'tax_rate' => (string) round($taxRate, 2),
                    'tax_amount' => (string) round($lineTax, 2),
                    'line_total' => (string) round($lineTotal, 2),
                ];
            }

            $issueDate = isset($data['issue_date']) ? $data['issue_date'] : now()->toDateString();
            $dueDate = $data['due_date'] ?? now()->addDays(30)->toDateString();

            $invoice = Invoice::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $data['company_id'],
                'branch_id' => $data['branch_id'] ?? null,
                'patient_id' => $data['patient_id'],
                'appointment_id' => $data['appointment_id'] ?? null,
                'invoice_number' => $this->numbers->generate('INV', 'invoices'),
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'status' => InvoiceStatus::Draft,
                'currency' => $data['currency'] ?? 'USD',
                'subtotal' => (string) round($subtotal, 2),
                'discount_amount' => (string) round($discountTotal, 2),
                'tax_amount' => (string) round($taxTotal, 2),
                'total_amount' => (string) round($total, 2),
                'paid_amount' => '0.00',
                'balance_amount' => (string) round($total, 2),
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            foreach ($lines as $line) {
                InvoiceItem::query()->create($line + ['invoice_id' => $invoice->id]);
            }

            return $invoice->fresh();
        });
    }
}
