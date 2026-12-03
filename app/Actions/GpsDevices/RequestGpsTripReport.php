<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Enums\GpsTripReportStatus;
use App\Jobs\FetchGpsTripReport;
use App\Models\GpsDeviceMovement;
use App\Models\GpsTripReport;
use Illuminate\Support\Facades\DB;

class RequestGpsTripReport
{
    /**
     * Ask in the background for the GPS report of the trip that the given removal ended (H50, criteria 2 and 6). Return
     * null when there is nothing to ask: the lock was not installed, it had no id in the monitoring platform, its
     * assignment was annulled, or the report is already being asked.
     */
    public function handle(GpsDeviceMovement $removal): ?GpsTripReport
    {
        $installation = $this->installationOf($removal);

        if ($installation?->certification_id === null || $removal->assignment?->monitoring_asset_id === null) {
            return null;
        }

        return DB::transaction(function () use ($installation, $removal): ?GpsTripReport {
            $report = GpsTripReport::query()->where('removal_movement_id', $removal->id)->lockForUpdate()->first()
                ?? new GpsTripReport(['removal_movement_id' => $removal->id, 'request_number' => 0]);

            if ($report->exists && $report->isInProgress()) {
                return null;
            }

            $report->fill([
                'certification_id' => $installation->certification_id,
                'gps_device_assignment_id' => $installation->gps_device_assignment_id,
                'installation_movement_id' => $installation->id,
                'status' => GpsTripReportStatus::Pending,
                'request_number' => $report->request_number + 1,
                'requested_at' => now(),
                'failure' => null,
                'draft' => null,
            ])->save();

            FetchGpsTripReport::dispatch($report->id, $report->request_number)->afterCommit();

            return $report;
        });
    }

    /**
     * Get the movement that installed the lock in the trip that the given one ended, if any.
     */
    private function installationOf(GpsDeviceMovement $removal): ?GpsDeviceMovement
    {
        if ($removal->from_status !== GpsDeviceStatus::Installed || $removal->to_status !== GpsDeviceStatus::Removed || $removal->type === GpsDeviceMovementType::AnnulmentRemoval) {
            return null;
        }

        return GpsDeviceMovement::query()
            ->where('gps_device_assignment_id', $removal->gps_device_assignment_id)
            ->where('to_status', GpsDeviceStatus::Installed)
            ->where('id', '<', $removal->id)
            ->latest('id')
            ->first();
    }
}
