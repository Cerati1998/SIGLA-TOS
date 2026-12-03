<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\Certification;
use App\Models\Checkpoint;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\GpsDeviceMaintenance;
use App\Models\GpsDeviceMovement;
use App\Models\User;

class RecordGpsDeviceMovement
{
    public function __construct(private RequestGpsTripReport $requestGpsTripReport) {}

    /**
     * Change the status of a GPS device, alone or with its assignment, and leave its movement (H44 to H48). A
     * removed device is released from its kit, and the GPS report of its trip is asked for (H50). It runs inside the
     * transaction of what moves the device.
     */
    public function handle(
        GpsDeviceAssignment|GpsDevice $moved,
        GpsDeviceMovementType $type,
        GpsDeviceStatus $status,
        User $user,
        ?GpsDeviceMovementOrigin $origin = null,
        ?Certification $certification = null,
        ?Checkpoint $checkpoint = null,
        ?string $reason = null,
        ?GpsDeviceMaintenance $maintenance = null,
    ): GpsDeviceMovement {
        $assignment = $moved instanceof GpsDeviceAssignment ? $moved : null;
        $gpsDevice = GpsDevice::withTrashed()->whereKey($moved instanceof GpsDeviceAssignment ? $moved->gps_device_id : $moved->id)->lockForUpdate()->firstOrFail();

        $movement = GpsDeviceMovement::query()->create([
            'gps_device_id' => $gpsDevice->id,
            'gps_device_assignment_id' => $assignment?->id,
            'gps_device_maintenance_id' => $maintenance?->id,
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
            $assignment?->update(['released_at' => now()]);
            $this->requestGpsTripReport->handle($movement);
        }

        return $movement;
    }
}
