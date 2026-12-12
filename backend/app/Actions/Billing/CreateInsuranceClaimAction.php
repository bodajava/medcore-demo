<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\InsuranceClaimStatus;
use App\Enums\InvoiceStatus;
use App\Exceptions\Billing\InvalidInvoiceTransitionException;
use App\Models\InsuranceClaim;
use App\Models\Invoice;
use App\Services\DocumentNumberService;
use Illuminate\Support\Str;

class CreateInsuranceClaimAction
{
    public function __construct(private readonly DocumentNumberService $numbers) {}

    public function execute(Invoice $invoice, string $provider, ?string $policyNumber): InsuranceClaim
    {
        if (in_array($invoice->status, [InvoiceStatus::Draft, InvoiceStatus::Cancelled], true)) {
            throw new InvalidInvoiceTransitionException('Insurance claims require an issued invoice.');
        }

        return InsuranceClaim::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $invoice->company_id,
            'branch_id' => $invoice->branch_id,
            'patient_id' => $invoice->patient_id,
            'invoice_id' => $invoice->id,
            'claim_number' => $this->numbers->generate('CLM', 'insurance_claims'),
            'provider' => $provider,
            'policy_number' => $policyNumber,
            'status' => InsuranceClaimStatus::Draft,
            'submitted_amount' => $invoice->total_amount,
        ]);
    }
}
