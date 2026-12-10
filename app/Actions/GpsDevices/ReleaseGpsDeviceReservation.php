<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReleaseGpsDeviceReservation
{
    public function __construct(private RecordGpsDeviceMovement $recordGpsDeviceMovement) {}

    /**
     * Release the reservation of a GPS lock with a reason: it is Disponible again (H53, criterion 3). Its status is checked
     * again under a lock, in case someone else released it meanwhile.
     *
     * @throws ValidationException With the key "gpsDevice", when the lock is not reserved.
     */
    public function handle(GpsDevice $gpsDevice, string $reason, User $user): GpsDeviceMovement
    {
        return DB::transaction(function () use ($gpsDevice, $reason, $user): GpsDeviceMovement {
            $locked = GpsDevice::withTrashed()->whereKey($gpsDevice->id)->lockForUpdate()->firstOrFail();

            if ($locked->trashed() || ! $locked->isReserved()) {
                throw ValidationException::withMessages([
                    'gpsDevice' => "{$locked->code} ya no está Reservado: otra persona liberó la reserva. Actualiza la lista.",
                ]);
            }

            return $this->recordGpsDeviceMovement->handle($locked, GpsDeviceMovementType::ReservationRelease, GpsDeviceStatus::Available, $user, reason: $reason);
        });
    }
}
