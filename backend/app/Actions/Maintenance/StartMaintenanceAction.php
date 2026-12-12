<?php

declare(strict_types=1);

namespace App\Actions\Maintenance;

use App\Exceptions\Admissions\MaintenanceConflictException;
use App\Models\Bed;
use App\Models\Room;
use App\Models\RoomMaintenanceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StartMaintenanceAction
{
    public function execute(
        RoomMaintenanceRequest $request,
        User $actor,
        int $companyId
    ): RoomMaintenanceRequest {
        return DB::transaction(function () use ($request, $actor, $companyId) {
            if ($request->company_id !== $companyId) {
                throw new \InvalidArgumentException('Maintenance request cross-tenant access.');
            }

            if ($request->status !== 'requested') {
                throw new MaintenanceConflictException('Maintenance request is not in requested status.');
            }

            // Update associated Room or Bed to maintenance if not occupied
            if ($request->bed_id) {
                $bed = Bed::where('id', $request->bed_id)->lockForUpdate()->first();
                if ($bed && $bed->status === 'occupied') {
                    throw new MaintenanceConflictException('Cannot start maintenance on an occupied bed.');
                }
                if ($bed) {
                    $bed->update(['status' => 'maintenance']);
                }
            } elseif ($request->room_id) {
                $room = Room::where('id', $request->room_id)->lockForUpdate()->first();
                if ($room) {
                    // Check if any bed in room is occupied
                    $occupied = Bed::where('room_id', $room->id)->where('status', 'occupied')->exists();
                    if ($occupied) {
                        throw new MaintenanceConflictException('Cannot start maintenance on a room with occupied beds.');
                    }
                    $room->update(['status' => 'maintenance']);
                    Bed::where('room_id', $room->id)->where('status', 'available')->update(['status' => 'maintenance']);
                }
            }

            $request->update([
                'status' => 'in_progress',
                'assigned_to' => $request->assigned_to ?? $actor->id,
            ]);

            return $request;
        });
    }
}
