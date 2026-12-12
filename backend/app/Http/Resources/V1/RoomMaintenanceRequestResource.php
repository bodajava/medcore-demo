<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomMaintenanceRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'room_id' => $this->room_id,
            'room_name' => $this->whenLoaded('room', fn () => $this->room->name),
            'bed_id' => $this->bed_id,
            'bed_code' => $this->whenLoaded('bed', fn () => $this->bed->code),
            'description' => $this->description,
            'priority' => $this->priority,
            'status' => $this->status,
            'requested_by' => $this->requested_by,
            'requester_name' => $this->whenLoaded('requester', fn () => $this->requester->name),
            'assigned_to' => $this->assigned_to,
            'assignee_name' => $this->whenLoaded('assignee', fn () => $this->assignee->name),
            'requested_at' => $this->requested_at?->toIso8601String(),
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'completion_notes' => $this->completion_notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
