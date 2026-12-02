<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceDestination;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\Kit;
use App\Models\KitDispatch;
use App\Models\User;

class AssignGpsDeviceToKit
{
    /**
     * Assign the GPS lock to the kit it leaves with (H44, criterion 5): it becomes Despachado and leaves its movement.
     * It runs inside the transaction of the dispatch, with the device locked and checked.
     */
    public function handle(GpsDevice $gpsDevice, Kit $kit, KitDispatch $kitDispatch, User $user): GpsDeviceAssignment
    {
        $assignment = GpsDeviceAssignment::query()->create([
            'gps_device_id' => $gpsDevice->id,
            'destination' => GpsDeviceDestination::Kit,
            'kit_id' => $kit->id,
            'kit_dispatch_id' => $kitDispatch->id,
        ]);

        $assignment->movements()->create([
            'gps_device_id' => $gpsDevice->id,
            'type' => GpsDeviceMovementType::Dispatch,
            'from_status' => $gpsDevice->status,
            'to_status' => GpsDeviceStatus::Dispatched,
            'user_id' => $user->id,
        ]);

        $gpsDevice->update(['status' => GpsDeviceStatus::Dispatched]);

        return $assignment;
    }
}
