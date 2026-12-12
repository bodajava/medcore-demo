<?php

declare(strict_types=1);

namespace App\Services\Insurance;

use App\Contracts\Insurance\InsuranceGatewayContract;
use App\Enums\SubmissionChannel;
use App\Models\InsuranceClaim;
use App\Models\InsurancePreAuthorization;
use App\Services\DocumentNumberService;

/**
 * Manual insurance gateway.
 *
 * This is the explicit local provider for the revenue cycle: submissions
 * are recorded as immutable attempts and the workflow continues through
 * explicit manual acknowledgment and adjudication. It is not a mock
 * fallback — external adapters must throw
 * InsuranceGatewayNotConfiguredException instead of faking success.
 */
final class ManualInsuranceGateway implements InsuranceGatewayContract
{
    public function __construct(
        private readonly ClaimPayloadService $payloadService,
        private readonly DocumentNumberService $numbers,
    ) {}

    public function submitPreAuthorization(InsurancePreAuthorization $preAuthorization): GatewaySubmissionResult
    {
        $preAuthorization->update([
            'authorization_number' => 'PA-EXT-'.$this->numbers->generate('AUTH', 'insurance_pre_authorizations'),
        ]);

        return GatewaySubmissionResult::received(SubmissionChannel::Manual->value);
    }

    public function submitClaim(InsuranceClaim $claim, string $payloadChecksum): GatewaySubmissionResult
    {
        return GatewaySubmissionResult::awaitingAcknowledgment(
            SubmissionChannel::Manual->value,
            $payloadChecksum,
        );
    }
}
