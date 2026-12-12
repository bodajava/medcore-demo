<?php

declare(strict_types=1);

namespace App\Http\Resources\Doctor;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DoctorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'employee_number' => $this->employee_number,
            'name' => $this->name,
            'name_ar' => $this->name_ar,
            'email' => $this->email,
            'phone' => $this->phone,
            'specialty' => $this->specialty,
            'department' => $this->department,
            'license_number' => $this->license_number,
            'license_expiry_date' => $this->license_expiry_date?->toDateString(),
            'education' => $this->education,
            'experience_years' => $this->experience_years,
            'consultation_fee' => (float) $this->consultation_fee,
            'status' => $this->status?->value,
            'rating' => (float) $this->rating,
            'avatar' => $this->avatar,
            'schedule' => $this->schedule ?? [],
            'branches' => $this->whenLoaded('branches', fn () => $this->branches->map(fn ($b) => ['uuid' => $b->uuid, 'name' => $b->name, 'is_primary' => $b->pivot->is_primary])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
