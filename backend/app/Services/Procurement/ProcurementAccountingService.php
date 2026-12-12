<?php

declare(strict_types=1);

namespace App\Services\Procurement;

use App\Models\GoodsReceipt;
use App\Models\JournalEntry;
use App\Models\SupplierInvoice;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Services\Accounting\AccountingAutoPostService;
use App\Services\Accounting\AccountingPeriodGuard;
use App\Support\MoneyMath;

/**
 * Posts procurement-related journal entries.
 *
 * Policy:
 *  - Goods receipt   : Dr Inventory, Cr Goods-Received-Not-Invoiced (GRNI).
 *  - Supplier invoice: Dr GRNI, Cr Accounts Payable (after three-way match).
 *  - Supplier return : Dr Accounts Payable (or GRNI when not yet invoiced),
 *                      Cr Inventory.
 *
 * Journal entries are always balanced. Closed accounting periods reject
 * posting. Missing accounting configuration raises
 * ACCOUNTING_CONFIGURATION_REQUIRED instead of silently skipping.
 */
final class ProcurementAccountingService
{
    public function __construct(
        private readonly AccountingAutoPostService $autoPost,
        private readonly AccountingPeriodGuard $periodGuard,
        private readonly ProcurementAccountingConfig $config,
    ) {}

    public function postGoodsReceipt(GoodsReceipt $receipt, User $user): JournalEntry
    {
        $accounts = $this->config->resolve($receipt->company);

        $inventoryValue = $this->receiptValue($receipt);

        $entryDate = $receipt->received_at->toDateString();
        $this->periodGuard->assertDatePostable($receipt->company, $entryDate);

        $entry = $this->autoPost->post(
            $receipt->company,
            $receipt->branch,
            $entryDate,
            'Goods receipt '.$receipt->receipt_number,
            'goods_receipt',
            $receipt->id,
            [
                ['account_code' => $accounts[ProcurementAccountingConfig::INVENTORY_ACCOUNT], 'debit' => $inventoryValue, 'credit' => '0'],
                ['account_code' => $accounts[ProcurementAccountingConfig::GRNI_ACCOUNT], 'debit' => '0', 'credit' => $inventoryValue],
            ],
            $user,
        );

        if ($entry === null) {
            throw new AccountingConfigurationRequiredException;
        }

        return $entry;
    }

    public function postSupplierInvoiceApproval(SupplierInvoice $invoice, User $user): JournalEntry
    {
        $accounts = $this->config->resolve($invoice->company);

        $entryDate = $invoice->invoice_date->toDateString();
        $this->periodGuard->assertDatePostable($invoice->company, $entryDate);

        $entry = $this->autoPost->post(
            $invoice->company,
            $invoice->branch,
            $entryDate,
            'Supplier invoice '.$invoice->supplier_invoice_number,
            'supplier_invoice',
            $invoice->id,
            [
                ['account_code' => $accounts[ProcurementAccountingConfig::GRNI_ACCOUNT], 'debit' => $invoice->total_amount, 'credit' => '0'],
                ['account_code' => $accounts[ProcurementAccountingConfig::AP_ACCOUNT], 'debit' => '0', 'credit' => $invoice->total_amount],
            ],
            $user,
        );

        if ($entry === null) {
            throw new AccountingConfigurationRequiredException;
        }

        return $entry;
    }

    public function postSupplierReturn(SupplierReturn $return, User $user): JournalEntry
    {
        $accounts = $this->config->resolve($return->company);

        $this->periodGuard->assertDatePostable($return->company, now()->toDateString());

        $entry = $this->autoPost->post(
            $return->company,
            $return->branch,
            now()->toDateString(),
            'Supplier return '.$return->return_number,
            'supplier_return',
            $return->id,
            [
                ['account_code' => $accounts[ProcurementAccountingConfig::AP_ACCOUNT], 'debit' => $return->total_amount, 'credit' => '0'],
                ['account_code' => $accounts[ProcurementAccountingConfig::INVENTORY_ACCOUNT], 'debit' => '0', 'credit' => $return->total_amount],
            ],
            $user,
        );

        if ($entry === null) {
            throw new AccountingConfigurationRequiredException;
        }

        return $entry;
    }

    public function receiptValue(GoodsReceipt $receipt): string
    {
        $total = '0';

        foreach ($receipt->lines()->get() as $line) {
            $total = MoneyMath::add($total, MoneyMath::mul($line->accepted_quantity, $line->unit_cost, 2), 2);
        }

        return $total;
    }
}
