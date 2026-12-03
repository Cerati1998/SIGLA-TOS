<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMaintenance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmGpsDeviceReturn
{
    public function __construct(private RecordGpsDeviceMovement $recordGpsDeviceMovement) {}

    /**
     * Confirm that a removed GPS lock is back in the warehouse (H46): it becomes Disponible or, with the data of its
     * departure, En mantenimiento (H47), in the branch of who confirms it. The return belongs to the trip it ends.
     *
     * @param  array{departed_on: string, expected_return_on: string|null, reason: string, provider_id: int|null}|null  $maintenanceData
     *
     * @throws ValidationException With the key "gpsDevice", when the lock is no longer removed.
     */
    public function handle(GpsDevice $gpsDevice, ?array $maintenanceData, ?string $notes, User $user): GpsDevice
    {
        return DB::transaction(function () use ($gpsDevice, $maintenanceData, $notes, $user): GpsDevice {
            $locked = GpsDevice::withTrashed()->whereKey($gpsDevice->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== GpsDeviceStatus::Removed) {
                throw ValidationException::withMessages(['gpsDevice' => "{$locked->code} ya no está Retirado: otro usuario confirmó su retorno."]);
            }

            $maintenance = $maintenanceData === null
                ? null
                : GpsDeviceMaintenance::query()->create([...$maintenanceData, 'gps_device_id' => $locked->id, 'departed_by' => $user->id]);

            $this->recordGpsDeviceMovement->handle(
                $locked->removal->assignment ?? $locked,
                GpsDeviceMovementType::WarehouseReturn,
                $maintenance === null ? GpsDeviceStatus::Available : GpsDeviceStatus::InMaintenance,
                $user,
                reason: $notes,
                maintenance: $maintenance,
            );

            $locked->update(['branch_id' => $user->branch_id]);

            return $locked->refresh();
        });
    }
}
