<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMaintenance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnGpsDeviceFromMaintenance
{
    public function __construct(private RecordGpsDeviceMovement $recordGpsDeviceMovement) {}

    /**
     * Bring a GPS lock back from its maintenance: it becomes Disponible (H47, criterion 4).
     *
     * @throws ValidationException With the key "gpsDevice", when it is no longer in maintenance.
     */
    public function handle(GpsDevice $gpsDevice, string $returnedOn, ?string $notes, User $user): GpsDeviceMaintenance
    {
        return DB::transaction(function () use ($gpsDevice, $returnedOn, $notes, $user): GpsDeviceMaintenance {
            $locked = GpsDevice::withTrashed()->whereKey($gpsDevice->id)->lockForUpdate()->firstOrFail();
            $maintenance = $locked->currentMaintenance()->lockForUpdate()->first();

            if ($maintenance === null) {
                throw ValidationException::withMessages(['gpsDevice' => "{$locked->code} ya no está En mantenimiento: otro usuario registró su retorno."]);
            }

            $maintenance->update(['returned_on' => $returnedOn, 'return_notes' => $notes, 'returned_by' => $user->id]);

            $this->recordGpsDeviceMovement->handle(
                $locked,
                GpsDeviceMovementType::MaintenanceReturn,
                GpsDeviceStatus::Available,
                $user,
                reason: $notes,
                maintenance: $maintenance,
            );

            return $maintenance;
        });
    }
}
