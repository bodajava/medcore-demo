<?php

declare(strict_types=1);

namespace App\Http\Resources\Insurance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClaimSubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'attempt_number' => $this->attempt_number,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'submission_channel' => $this->submission_channel?->value,
            'payload_checksum' => $this->payload_checksum,
            'response_status' => $this->response_status,
            'response_code' => $this->response_code,
            'response_received_at' => $this->response_received_at?->toIso8601String(),
        ];
    }
}
