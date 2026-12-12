<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\InsuranceClaimStatus;
use App\Exceptions\Billing\InvalidInvoiceTransitionException;
use App\Models\InsuranceClaim;

class SubmitInsuranceClaimAction
{
    public function execute(InsuranceClaim $claim): InsuranceClaim
    {
        if ($claim->status !== InsuranceClaimStatus::Draft) {
            throw new InvalidInvoiceTransitionException('Only draft claims can be submitted.');
        }

        $claim->update([
            'status' => InsuranceClaimStatus::Submitted,
            'submitted_at' => now(),
        ]);

        return $claim->fresh();
    }
}
