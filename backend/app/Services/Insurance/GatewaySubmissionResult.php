<?php

declare(strict_types=1);

namespace App\Services\Insurance;

/**
 * Result of a gateway interaction.
 *
 * - awaiting_acknowledgment: submission recorded; an explicit manual
 *   acknowledgment is required before the workflow may continue.
 * - received: the payer acknowledged receipt automatically (pre-auth path).
 */
final readonly class GatewaySubmissionResult
{
    public function __construct(
        public string $status,
        public string $channel,
        public ?string $checksum = null,
    ) {}

    public static function awaitingAcknowledgment(string $channel, string $checksum): self
    {
        return new self('awaiting_acknowledgment', $channel, $checksum);
    }

    public static function received(string $channel): self
    {
        return new self('received', $channel);
    }
}
