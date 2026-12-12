<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\InsuranceClaimStatus;
use App\Exceptions\Billing\InvalidInvoiceTransitionException;
use App\Models\InsuranceClaim;

class ProcessInsuranceClaimAction
{
    public function execute(InsuranceClaim $claim, bool $approved, string|int|float|null $approvedAmount = null, ?string $rejectionReason = null): InsuranceClaim
    {
        if ($claim->status !== InsuranceClaimStatus::Submitted) {
            throw new InvalidInvoiceTransitionException('Only submitted claims can be processed.');
        }

        $claim->update([
            'status' => $approved ? InsuranceClaimStatus::Approved : InsuranceClaimStatus::Rejected,
            'approved_amount' => $approved ? ($approvedAmount ?? $claim->submitted_amount) : null,
            'rejected_amount' => $approved ? null : $claim->submitted_amount,
            'processed_at' => now(),
            'rejection_reason' => $approved ? null : $rejectionReason,
        ]);

        return $claim->fresh();
    }
}
