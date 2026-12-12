<?php

declare(strict_types=1);

namespace App\Actions\Maintenance;

use App\Models\Bed;
use App\Models\Room;
use App\Models\RoomMaintenanceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CompleteMaintenanceAction
{
    public function execute(
        RoomMaintenanceRequest $request,
        User $actor,
        int $companyId,
        ?string $completionNotes = null
    ): RoomMaintenanceRequest {
        return DB::transaction(function () use ($request, $companyId, $completionNotes) {
            if ($request->company_id !== $companyId) {
                throw new \InvalidArgumentException('Maintenance request cross-tenant access.');
            }

            if ($request->status === 'completed') {
                return $request;
            }

            if ($request->bed_id) {
                $bed = Bed::find($request->bed_id);
                if ($bed && $bed->status === 'maintenance') {
                    $bed->update(['status' => 'available']);
                }
            } elseif ($request->room_id) {
                $room = Room::find($request->room_id);
                if ($room && $room->status === 'maintenance') {
                    $room->update(['status' => 'available']);
                    Bed::where('room_id', $room->id)->where('status', 'maintenance')->update(['status' => 'available']);
                }
            }

            $request->update([
                'status' => 'completed',
                'completed_at' => now(),
                'completion_notes' => $completionNotes,
            ]);

            return $request;
        });
    }
}
