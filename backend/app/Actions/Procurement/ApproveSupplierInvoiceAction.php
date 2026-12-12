<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Enums\SupplierInvoiceStatus;
use App\Exceptions\Procurement\InvalidSupplierInvoiceTransitionException;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Procurement\ProcurementAccountingService;
use Illuminate\Support\Facades\DB;

class ApproveSupplierInvoiceAction
{
    public function __construct(
        private readonly ProcurementAccountingService $accounting,
        private readonly AuditService $audit,
    ) {}

    /**
     * Approve a matched supplier invoice and settle GRNI into Accounts
     * Payable. Accounting configuration is required; a missing configuration
     * raises ACCOUNTING_CONFIGURATION_REQUIRED and leaves the invoice
     * unmatched-approved state untouched.
     */
    public function execute(SupplierInvoice $invoice, User $user): SupplierInvoice
    {
        if ($invoice->status !== SupplierInvoiceStatus::Matched) {
            throw new InvalidSupplierInvoiceTransitionException('Only matched supplier invoices can be approved.');
        }

        return DB::transaction(function () use ($invoice, $user): SupplierInvoice {
            $invoice = $invoice->fresh();

            $this->accounting->postSupplierInvoiceApproval($invoice, $user);

            $invoice->update(['status' => SupplierInvoiceStatus::Approved->value]);

            $this->audit->record($user, 'supplier_invoice.approved', 'supplier_invoice', $invoice->id, $invoice->uuid, [
                'number' => $invoice->supplier_invoice_number,
                'total' => $invoice->total_amount,
            ]);

            return $invoice->fresh();
        });
    }
}
