<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\Certification;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Install the GPS lock of the kit of a certification (H45): confirmed by the inspector, or assumed when the certification
 * is closed. A lock that is not Despachado, or a kit without a lock, is left as it is.
 */
class InstallGpsDevice
{
    public function __construct(private RecordGpsDeviceMovement $recordGpsDeviceMovement) {}

    /**
     * Confirm that the lock was installed (criterion 2). Return false when there is nothing to confirm: the
     * certification was closed or annulled meanwhile, or the lock is no longer Despachado.
     */
    public function confirm(Certification $certification, User $user): bool
    {
        return DB::transaction(function () use ($certification, $user): bool {
            $locked = Certification::query()->whereKey($certification->id)->lockForUpdate()->firstOrFail();

            return ! $locked->isReadOnly() && $this->install($locked, $user, GpsDeviceMovementOrigin::Confirmed);
        });
    }

    /**
     * Take the installation for granted when the certification is closed (criterion 3). It runs inside the transaction
     * of the closing.
     */
    public function assume(Certification $certification, User $user): void
    {
        $this->install($certification, $user, GpsDeviceMovementOrigin::Assumed);
    }

    private function install(Certification $certification, User $user, GpsDeviceMovementOrigin $origin): bool
    {
        $assignment = GpsDeviceAssignment::query()->activeOfKit($certification->kit_id)->lockForUpdate()->first();

        if ($assignment === null || GpsDevice::withTrashed()->whereKey($assignment->gps_device_id)->lockForUpdate()->value('status') !== GpsDeviceStatus::Dispatched) {
            return false;
        }

        $this->recordGpsDeviceMovement->handle($assignment, GpsDeviceMovementType::Installation, GpsDeviceStatus::Installed, $user, $origin, $certification);

        return true;
    }
}
