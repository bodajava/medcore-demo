<?php

declare(strict_types=1);

namespace App\Http\Resources\Pharmacy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicationImportJobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'status' => $this->status?->value,
            'original_filename' => $this->original_filename,
            'file_type' => $this->file_type?->value,
            'file_size' => $this->file_size,
            'file_checksum' => $this->file_checksum,
            'import_mode' => $this->import_mode?->value,
            'duplicate_policy' => $this->duplicate_policy?->value,
            'total_rows' => $this->total_rows,
            'processed_rows' => $this->processed_rows,
            'inserted_rows' => $this->inserted_rows,
            'updated_rows' => $this->updated_rows,
            'skipped_rows' => $this->skipped_rows,
            'duplicate_rows' => $this->duplicate_rows,
            'failed_rows' => $this->failed_rows,
            'error_count' => $this->error_count,
            'chunk_count' => $this->chunk_count,
            'current_chunk' => $this->current_chunk,
            'last_processed_row' => $this->last_processed_row,
            'started_at' => $this->started_at?->toIso8601String(),
            'last_progress_at' => $this->last_progress_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'failure_code' => $this->failure_code,
            'failure_reason' => $this->sanitized_failure_message,
            'requested_by' => [
                'id' => $this->requester?->id,
                'name' => $this->requester?->name,
            ],
            'headers' => $this->options_json['headers'] ?? null,
            'sample' => $this->options_json['sample'] ?? null,
            'detected_columns' => $this->options_json['detected_columns'] ?? null,
            'mapping' => $this->mapping_json,
            'options' => $this->options_json,
            'dry_run' => $this->dry_run_json,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
