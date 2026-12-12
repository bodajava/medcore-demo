<?php

declare(strict_types=1);

namespace App\Actions\Maintenance;

use App\Models\RoomMaintenanceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateMaintenanceRequestAction
{
    public function execute(
        User $actor,
        int $companyId,
        ?int $branchId,
        array $data
    ): RoomMaintenanceRequest {
        return DB::transaction(function () use ($actor, $companyId, $branchId, $data) {
            $request = RoomMaintenanceRequest::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'room_id' => $data['room_id'] ?? null,
                'bed_id' => $data['bed_id'] ?? null,
                'description' => $data['description'],
                'priority' => $data['priority'] ?? 'medium',
                'status' => 'requested',
                'requested_by' => $actor->id,
                'assigned_to' => $data['assigned_to'] ?? null,
                'requested_at' => now(),
                'scheduled_at' => $data['scheduled_at'] ?? null,
            ]);

            return $request;
        });
    }
}
