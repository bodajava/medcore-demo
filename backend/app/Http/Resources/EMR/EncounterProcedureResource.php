<?php

declare(strict_types=1);

namespace App\Http\Resources\EMR;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EncounterProcedureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'coding_system' => $this->coding_system,
            'name' => $this->name,
            'description' => $this->description,
            'performed_at' => $this->performed_at?->toIso8601String(),
            'performed_by' => $this->performedBy?->name,
            'status' => $this->status?->value,
        ];
    }
}
