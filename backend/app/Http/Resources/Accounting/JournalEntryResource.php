<?php

declare(strict_types=1);

namespace App\Http\Resources\Accounting;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JournalEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'entry_number' => $this->entry_number,
            'entry_date' => $this->entry_date?->toDateString(),
            'description' => $this->description,
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'status' => $this->status?->value,
            'posted_at' => $this->posted_at?->toIso8601String(),
            'reverses_entry_uuid' => $this->reversesEntry?->uuid,
            'created_at' => $this->created_at?->toIso8601String(),
            'lines' => JournalLineResource::collection($this->whenLoaded('lines')),
        ];
    }
}
