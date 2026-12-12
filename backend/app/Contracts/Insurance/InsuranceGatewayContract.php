<?php

declare(strict_types=1);

namespace App\Contracts\Insurance;

use App\Models\InsuranceClaim;
use App\Models\InsurancePreAuthorization;
use App\Services\Insurance\GatewaySubmissionResult;

interface InsuranceGatewayContract
{
    /**
     * Submit a pre-authorization to the payer.
     *
     * The manual adapter acknowledges receipt (moving the request into
     * "pending" payer review). Unconfigured adapters must throw
     * InsuranceGatewayNotConfiguredException — never fake success.
     */
    public function submitPreAuthorization(InsurancePreAuthorization $preAuthorization): GatewaySubmissionResult;

    /**
     * Submit a claim to the payer.
     *
     * Returns the submission result; a manual workflow requires an explicit
     * acknowledgment step before the claim is considered received.
     */
    public function submitClaim(InsuranceClaim $claim, string $payloadChecksum): GatewaySubmissionResult;
}
