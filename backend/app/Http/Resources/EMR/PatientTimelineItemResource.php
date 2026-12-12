<?php

declare(strict_types=1);

namespace App\Http\Resources\EMR;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientTimelineItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'type' => $this->resource['type'],
            'timestamp' => $this->resource['timestamp'],
            'title' => $this->resource['title'],
            'subtitle' => $this->resource['subtitle'],
            'metadata' => $this->resource['metadata'],
        ];
    }
}
