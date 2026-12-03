<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceStatus;
use App\Models\Certification;
use App\Models\GpsDeviceMovement;
use App\Models\GpsTripReport;
use App\Services\GpsTrip;

class ListGpsTrips
{
    /**
     * List the trips of the GPS locks that a unit carried installed, in order, each with its report (H50, criterion 3):
     * with a reassignment there is more than one. An annulled certification has none.
     *
     * @return list<GpsTrip>
     */
    public function handle(Certification $certification): array
    {
        if ($certification->isAnnulled()) {
            return [];
        }

        $installations = GpsDeviceMovement::query()
            ->where('certification_id', $certification->id)
            ->where('to_status', GpsDeviceStatus::Installed)
            ->with(['gpsDevice.gpsDeviceModel', 'assignment.gpsDevice.gpsDeviceModel', 'certification', 'user'])
            ->orderBy('id')
            ->get();

        $removals = GpsDeviceMovement::query()
            ->whereIn('gps_device_assignment_id', $installations->pluck('gps_device_assignment_id'))
            ->where('to_status', GpsDeviceStatus::Removed)
            ->with(['assignment', 'certification', 'user'])
            ->get()
            ->keyBy('gps_device_assignment_id');

        $reports = GpsTripReport::query()
            ->whereIn('removal_movement_id', $removals->pluck('id'))
            ->get()
            ->keyBy('removal_movement_id');

        return array_values($installations->map(function (GpsDeviceMovement $installation) use ($removals, $reports): GpsTrip {
            $removal = $removals->get($installation->gps_device_assignment_id);

            return new GpsTrip($installation, $removal, $removal === null ? null : $reports->get($removal->id));
        })->all());
    }
}
