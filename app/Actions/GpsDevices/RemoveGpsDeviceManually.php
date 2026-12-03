<?php

namespace App\Actions\GpsDevices;

use App\Enums\CertificationStatus;
use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\Certification;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RemoveGpsDeviceManually
{
    public function __construct(private RecordGpsDeviceMovement $recordGpsDeviceMovement) {}

    /**
     * Remove by hand an installed GPS lock whose certification is closed, because its unit does not go through a
     * checkpoint or the lock comes back by other means (H46, criterion 5). It is released from its kit, so a later
     * checkpoint does not ask for it. The certification, its kit and the lock are checked again under a lock.
     *
     * @throws ValidationException With the key "gpsDevice", when the lock cannot be removed by hand.
     */
    public function handle(GpsDevice $gpsDevice, string $reason, User $user): void
    {
        DB::transaction(function () use ($gpsDevice, $reason, $user): void {
            $kitId = $gpsDevice->activeAssignment()->value('kit_id');
            $certification = Certification::query()->where('kit_id', $kitId)->whereNull('annulled_at')->lockForUpdate()->first();
            $assignment = GpsDeviceAssignment::query()->where('gps_device_id', $gpsDevice->id)->where('kit_id', $kitId)->whereNull('released_at')->lockForUpdate()->first();
            $locked = GpsDevice::withTrashed()->whereKey($gpsDevice->id)->lockForUpdate()->firstOrFail();

            if ($assignment === null || $locked->status !== GpsDeviceStatus::Installed) {
                throw ValidationException::withMessages(['gpsDevice' => "{$locked->code} ya no está Instalado: está {$locked->status->label()}."]);
            }

            if ($certification?->status() !== CertificationStatus::Closed) {
                throw ValidationException::withMessages(['gpsDevice' => "La certificación de {$locked->code} ya no está Cerrada."]);
            }

            $this->recordGpsDeviceMovement->handle(
                $assignment,
                GpsDeviceMovementType::ManualRemoval,
                GpsDeviceStatus::Removed,
                $user,
                GpsDeviceMovementOrigin::Manual,
                $certification,
                reason: $reason,
            );
        });
    }
}
