<?php

declare(strict_types=1);

namespace App\Http\Resources\EMR;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EncounterDiagnosisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'coding_system' => $this->coding_system,
            'description' => $this->description,
            'type' => $this->type?->value,
            'is_primary' => $this->is_primary,
            'diagnosed_at' => $this->diagnosed_at?->toIso8601String(),
            'diagnosed_by' => $this->diagnosedBy?->name,
        ];
    }
}
