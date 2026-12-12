<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\SupplierInvoiceStatus;
use App\Exceptions\Procurement\DuplicateSupplierInvoiceException;
use App\Models\Company;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Support\MoneyMath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateSupplierInvoiceAction
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * Create a supplier invoice (accounts payable). All totals are computed
     * server-side; client-provided totals are ignored.
     *
     * @param  array{
     *     purchase_order_id?: int|null,
     *     goods_receipt_id?: int|null,
     *     supplier_invoice_number: string,
     *     invoice_date?: string|null,
     *     due_date?: string|null,
     *     currency?: string|null,
     *     lines: array<int, array{
     *         purchase_order_line_id?: int|null,
     *         goods_receipt_line_id?: int|null,
     *         inventory_item_id: int,
     *         quantity: string|float,
     *         unit?: string|null,
     *         unit_price: string|float,
     *         tax_rate?: string|float|null,
     *     }>,
     * }  $data
     */
    public function execute(Supplier $supplier, Company $company, array $data, User $user): SupplierInvoice
    {
        $duplicate = SupplierInvoice::query()
            ->where('company_id', $company->id)
            ->where('supplier_id', $supplier->id)
            ->where('supplier_invoice_number', $data['supplier_invoice_number'])
            ->exists();

        if ($duplicate) {
            throw new DuplicateSupplierInvoiceException;
        }

        $purchaseOrder = null;
        if (! empty($data['purchase_order_id'])) {
            $purchaseOrder = PurchaseOrder::query()
                ->where('company_id', $company->id)
                ->where('id', $data['purchase_order_id'])
                ->firstOrFail();
        }

        $goodsReceipt = null;
        if (! empty($data['goods_receipt_id'])) {
            $goodsReceipt = GoodsReceipt::query()
                ->where('company_id', $company->id)
                ->where('id', $data['goods_receipt_id'])
                ->firstOrFail();
        }

        return DB::transaction(function () use ($supplier, $company, $data, $user, $purchaseOrder, $goodsReceipt): SupplierInvoice {
            $invoice = SupplierInvoice::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $company->id,
                'supplier_id' => $supplier->id,
                'purchase_order_id' => $purchaseOrder?->id,
                'goods_receipt_id' => $goodsReceipt?->id,
                'supplier_invoice_number' => $data['supplier_invoice_number'],
                'invoice_date' => $data['invoice_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? now()->addDays($supplier->payment_terms_days)->toDateString(),
                'currency' => $data['currency'] ?? $supplier->currency,
                'subtotal' => '0',
                'tax_amount' => '0',
                'total_amount' => '0',
                'paid_amount' => '0',
                'balance_due' => '0',
                'status' => SupplierInvoiceStatus::Draft->value,
                'created_by' => $user->id,
            ]);

            $subtotal = '0';
            $tax = '0';

            foreach ($data['lines'] as $line) {
                $quantity = (string) $line['quantity'];
                $unitPrice = (string) $line['unit_price'];
                $taxRate = (string) ($line['tax_rate'] ?? '0');
                $lineSubtotal = MoneyMath::mul($quantity, $unitPrice, 2);
                $lineTax = MoneyMath::mul($lineSubtotal, MoneyMath::div($taxRate, '100', 6), 2);
                $lineTotal = MoneyMath::add($lineSubtotal, $lineTax, 2);

                $invoice->lines()->create([
                    'purchase_order_line_id' => $line['purchase_order_line_id'] ?? null,
                    'goods_receipt_line_id' => $line['goods_receipt_line_id'] ?? null,
                    'inventory_item_id' => $line['inventory_item_id'],
                    'quantity' => $quantity,
                    'unit' => $line['unit'] ?? 'unit',
                    'unit_price' => $unitPrice,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                ]);

                $subtotal = MoneyMath::add($subtotal, $lineSubtotal, 2);
                $tax = MoneyMath::add($tax, $lineTax, 2);
            }

            $total = MoneyMath::add($subtotal, $tax, 2);

            $invoice->update([
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'balance_due' => $total,
            ]);

            $this->audit->record($user, 'supplier_invoice.created', 'supplier_invoice', $invoice->id, $invoice->uuid, [
                'number' => $invoice->supplier_invoice_number,
                'total' => $total,
            ]);

            return $invoice->load('lines.inventoryItem');
        });
    }
}
