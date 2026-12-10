<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReserveGpsDevice
{
    public function __construct(private RecordGpsDeviceMovement $recordGpsDeviceMovement) {}

    /**
     * Reserve an available GPS lock with a reason (H53, criterion 1). Its status is checked again under a lock, in case
     * someone else reserved, dispatched or sent it to maintenance meanwhile.
     *
     * @throws ValidationException With the key "gpsDevice", when the lock is not available.
     */
    public function handle(GpsDevice $gpsDevice, string $reason, User $user): GpsDeviceMovement
    {
        return DB::transaction(function () use ($gpsDevice, $reason, $user): GpsDeviceMovement {
            $locked = GpsDevice::withTrashed()->whereKey($gpsDevice->id)->lockForUpdate()->firstOrFail();

            if ($locked->trashed() || ! $locked->isAvailable()) {
                throw ValidationException::withMessages([
                    'gpsDevice' => "{$locked->code} ya no está Disponible: otra persona lo reservó, lo despachó o lo envió a mantenimiento. Actualiza la lista.",
                ]);
            }

            return $this->recordGpsDeviceMovement->handle($locked, GpsDeviceMovementType::Reservation, GpsDeviceStatus::Reserved, $user, reason: $reason);
        });
    }
}
