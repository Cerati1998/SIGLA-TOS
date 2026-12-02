<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\Certification;
use App\Models\Checkpoint;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\GpsDeviceMovement;
use App\Models\User;

class RecordGpsDeviceMovement
{
    /**
     * Change the status of the GPS device of an assignment and leave its movement (H44 and H45). A removed device is
     * released from its kit. It runs inside the transaction of what moves the device.
     */
    public function handle(
        GpsDeviceAssignment $assignment,
        GpsDeviceMovementType $type,
        GpsDeviceStatus $status,
        User $user,
        ?GpsDeviceMovementOrigin $origin = null,
        ?Certification $certification = null,
        ?Checkpoint $checkpoint = null,
        ?string $reason = null,
    ): GpsDeviceMovement {
        $gpsDevice = GpsDevice::withTrashed()->whereKey($assignment->gps_device_id)->lockForUpdate()->firstOrFail();

        $movement = $assignment->movements()->create([
            'gps_device_id' => $gpsDevice->id,
            'type' => $type,
            'from_status' => $gpsDevice->status,
            'to_status' => $status,
            'origin' => $origin,
            'certification_id' => $certification?->id,
            'checkpoint_id' => $checkpoint?->id,
            'reason' => $reason,
            'user_id' => $user->id,
        ]);

        $gpsDevice->update(['status' => $status]);

        if ($status === GpsDeviceStatus::Removed) {
            $assignment->update(['released_at' => now()]);
        }

        return $movement;
    }
}
