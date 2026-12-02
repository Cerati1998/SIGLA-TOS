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
    public function __construct(private RecordGpsDeviceMovement $recordGpsDeviceMovement) {}

    /**
     * Assign the GPS lock to the kit it leaves with (H44, criterion 5): it becomes Despachado and leaves its movement.
     * The assignment keeps the id the lock has now in the monitoring platform, so a later change does not mix up the
     * reports of its trips (H45). It runs inside the transaction of the dispatch, with the device locked and checked.
     */
    public function handle(GpsDevice $gpsDevice, Kit $kit, KitDispatch $kitDispatch, User $user): GpsDeviceAssignment
    {
        $assignment = GpsDeviceAssignment::query()->create([
            'gps_device_id' => $gpsDevice->id,
            'destination' => GpsDeviceDestination::Kit,
            'kit_id' => $kit->id,
            'kit_dispatch_id' => $kitDispatch->id,
            'monitoring_asset_id' => $gpsDevice->monitoring_asset_id,
        ]);

        $this->recordGpsDeviceMovement->handle($assignment, GpsDeviceMovementType::Dispatch, GpsDeviceStatus::Dispatched, $user);

        return $assignment;
    }
}
