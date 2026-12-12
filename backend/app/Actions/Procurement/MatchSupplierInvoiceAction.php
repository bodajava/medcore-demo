<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\PurchaseOrderStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Exceptions\Procurement\InvalidSupplierInvoiceTransitionException;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Procurement\ThreeWayMatchService;
use App\Support\MoneyMath;
use Illuminate\Support\Facades\DB;

class MatchSupplierInvoiceAction
{
    public function __construct(
        private readonly ThreeWayMatchService $matcher,
        private readonly AuditService $audit,
    ) {}

    /**
     * Run three-way matching (PO x Goods Receipt x Invoice). On success the
     * invoice moves to matched and the linked purchase order's invoiced
     * quantities are updated.
     */
    public function execute(SupplierInvoice $invoice, User $user): SupplierInvoice
    {
        if (! in_array($invoice->status, [SupplierInvoiceStatus::Draft, SupplierInvoiceStatus::PendingMatch], true)) {
            throw new InvalidSupplierInvoiceTransitionException('Only draft supplier invoices can be matched.');
        }

        $this->matcher->assertMatchOrFail($invoice, $invoice->company);

        return DB::transaction(function () use ($invoice, $user): SupplierInvoice {
            $invoice = $invoice->fresh();

            $invoice->update(['status' => SupplierInvoiceStatus::Matched->value]);

            $order = $invoice->purchaseOrder;

            if ($order !== null) {
                $poLines = $order->lines()->lockForUpdate()->get()->keyBy('id');

                $fullyInvoiced = true;

                foreach ($invoice->lines()->get() as $line) {
                    $poLine = $poLines->get($line->purchase_order_line_id);

                    if ($poLine === null) {
                        continue;
                    }

                    $poLine->update([
                        'invoiced_quantity' => MoneyMath::add($poLine->invoiced_quantity, $line->quantity, 3),
                    ]);

                    if (MoneyMath::compare($poLine->fresh()->invoiced_quantity, $poLine->ordered_quantity) < 0) {
                        $fullyInvoiced = false;
                    }
                }

                $order->update([
                    'status' => $fullyInvoiced
                        ? PurchaseOrderStatus::Invoiced->value
                        : PurchaseOrderStatus::PartiallyInvoiced->value,
                ]);
            }

            $this->audit->record($user, 'supplier_invoice.matched', 'supplier_invoice', $invoice->id, $invoice->uuid, [
                'number' => $invoice->supplier_invoice_number,
            ]);

            return $invoice->fresh(['lines', 'purchaseOrder']);
        });
    }
}
