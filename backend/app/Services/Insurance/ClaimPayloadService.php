<?php

declare(strict_types=1);

namespace App\Services\Insurance;

use App\Models\InsuranceClaim;

/**
 * Builds the canonical payload checksum for a claim submission.
 *
 * The payload snapshot contains no policy/member numbers and no PHI:
 * it references the policy by uuid only. The checksum allows a submitted
 * claim's content to be verified without trusting client-provided data.
 */
final class ClaimPayloadService
{
    public function checksumFor(InsuranceClaim $claim): string
    {
        $lines = $claim->lines()
            ->get()
            ->map(fn ($line) => [
                'service_code' => $line->service_code,
                'quantity' => $line->quantity,
                'unit_price' => $line->unit_price,
                'claimed_amount' => $line->claimed_amount,
            ])
            ->all();

        $payload = [
            'claim_number' => $claim->claim_number,
            'version' => $claim->version,
            'claim_type' => $claim->claim_type?->value ?? 'professional',
            'patient_uuid' => $claim->patient?->uuid,
            'policy_uuid' => $claim->policy?->uuid,
            'payer_uuid' => $claim->payer?->uuid,
            'encounter_uuid' => $claim->encounter?->uuid,
            'total_claimed' => $claim->total_claimed,
            'lines' => $lines,
        ];

        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
