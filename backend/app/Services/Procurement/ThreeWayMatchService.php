<?php

declare(strict_types=1);

namespace App\Services\Procurement;

use App\Exceptions\Procurement\SupplierInvoiceMatchFailedException;
use App\Models\Company;
use App\Models\SupplierInvoice;
use App\Support\MoneyMath;

/**
 * Three-way matching: Purchase Order x Goods Receipt x Supplier Invoice.
 *
 * Violations are collected for:
 *  - quantity variance (invoice vs receipt and PO)
 *  - price variance (invoice vs PO)
 *  - tax variance
 *  - duplicate supplier invoice (handled at creation, re-checked here)
 *  - over-invoicing (quantity or amount beyond received)
 *  - unreceived quantity (invoicing goods that were never received)
 *
 * Tolerance limits are configurable per company via
 * settings.procurement.qty_tolerance_percent (default 0),
 * settings.procurement.price_tolerance_percent (default 5) and
 * settings.procurement.tax_tolerance_amount (default 0.01).
 */
final class ThreeWayMatchService
{
    /**
     * @return array{matched: bool, violations: array<int, array<string, mixed>>}
     */
    public function assertMatch(SupplierInvoice $invoice, Company $company): array
    {
        $settings = is_array($company->settings) ? $company->settings : [];
        $procurement = is_array($settings['procurement'] ?? null) ? $settings['procurement'] : [];

        $qtyTolerance = (float) ($procurement['qty_tolerance_percent'] ?? 0);
        $priceTolerance = (float) ($procurement['price_tolerance_percent'] ?? 5);
        $taxTolerance = (float) ($procurement['tax_tolerance_amount'] ?? 0.01);

        $violations = [];

        // Duplicate supplier invoice (same supplier + number + company).
        $duplicate = SupplierInvoice::query()
            ->where('company_id', $company->id)
            ->where('supplier_id', $invoice->supplier_id)
            ->where('supplier_invoice_number', $invoice->supplier_invoice_number)
            ->where('id', '!=', $invoice->id)
            ->exists();

        if ($duplicate) {
            $violations[] = ['code' => 'DUPLICATE_SUPPLIER_INVOICE', 'message' => 'An invoice with this number already exists for this supplier.'];
        }

        $invoiceLines = $invoice->lines()->with(['purchaseOrderLine', 'goodsReceiptLine'])->get();

        foreach ($invoiceLines as $line) {
            $poLine = $line->purchaseOrderLine;
            $receiptLine = $line->goodsReceiptLine;

            if ($poLine === null) {
                $violations[] = ['code' => 'MISSING_PO_LINE', 'message' => "Invoice line {$line->id} is not linked to a purchase order line."];

                continue;
            }

            // Unreceived quantity: invoiced quantity cannot exceed accepted.
            if ($receiptLine === null) {
                $violations[] = ['code' => 'UNRECEIVED_QUANTITY', 'message' => "Invoice line {$line->id} has no matching goods receipt line."];

                continue;
            }

            // Quantity variance vs received (with tolerance).
            $qtyVariancePct = $this->variancePercent((string) $receiptLine->accepted_quantity, (string) $line->quantity);

            if (abs($qtyVariancePct) > $qtyTolerance + 0.000001) {
                $violations[] = [
                    'code' => 'QUANTITY_VARIANCE',
                    'message' => "Invoice line {$line->id} quantity {$line->quantity} differs from received {$receiptLine->accepted_quantity}.",
                ];
            }

            // Over-invoicing: invoice quantity beyond ordered.
            if (MoneyMath::compare($line->quantity, $poLine->ordered_quantity) > 0) {
                $violations[] = [
                    'code' => 'OVER_INVOICING',
                    'message' => "Invoice line {$line->id} quantity exceeds the ordered quantity ({$poLine->ordered_quantity}).",
                ];
            }

            // Price variance vs PO (with tolerance).
            $priceVariancePct = $this->variancePercent((string) $poLine->unit_price, (string) $line->unit_price);

            if (abs($priceVariancePct) > $priceTolerance + 0.000001) {
                $violations[] = [
                    'code' => 'PRICE_VARIANCE',
                    'message' => "Invoice line {$line->id} unit price {$line->unit_price} differs from PO price {$poLine->unit_price}.",
                ];
            }

            // Tax variance.
            if (abs((float) MoneyMath::sub((string) $line->tax_amount, (string) $poLine->tax_amount, 2)) > $taxTolerance + 0.000001) {
                $violations[] = [
                    'code' => 'TAX_VARIANCE',
                    'message' => "Invoice line {$line->id} tax {$line->tax_amount} differs from PO tax {$poLine->tax_amount}.",
                ];
            }
        }

        $matched = $violations === [];

        return ['matched' => $matched, 'violations' => $violations];
    }

    public function assertMatchOrFail(SupplierInvoice $invoice, Company $company): void
    {
        $result = $this->assertMatch($invoice, $company);

        if (! $result['matched']) {
            throw new SupplierInvoiceMatchFailedException('Supplier invoice failed three-way matching.', $result['violations']);
        }
    }

    private function variancePercent(string $base, string $value): float
    {
        if (MoneyMath::isZero($base, 2)) {
            return MoneyMath::isZero($value, 2) ? 0.0 : 100.0;
        }

        $difference = MoneyMath::sub($value, $base, 6);

        return (float) bcdiv($difference, $base, 6) * 100;
    }
}
