<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMaintenance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SendGpsDeviceToMaintenance
{
    public function __construct(private RecordGpsDeviceMovement $recordGpsDeviceMovement) {}

    /**
     * Send an available GPS lock to maintenance (H47, criterion 1). Its status is checked again under a lock, in case it
     * was dispatched meanwhile.
     *
     * @param  array{departed_on: string, expected_return_on: string|null, reason: string, provider_id: int|null}  $data
     *
     * @throws ValidationException With the key "gpsDevice", when the lock is not available.
     */
    public function handle(GpsDevice $gpsDevice, array $data, User $user): GpsDeviceMaintenance
    {
        return DB::transaction(function () use ($gpsDevice, $data, $user): GpsDeviceMaintenance {
            $locked = GpsDevice::withTrashed()->whereKey($gpsDevice->id)->lockForUpdate()->firstOrFail();

            if ($locked->trashed() || ! $locked->isAvailable()) {
                throw ValidationException::withMessages(['gpsDevice' => $this->refusal($locked)]);
            }

            $maintenance = GpsDeviceMaintenance::query()->create([...$data, 'gps_device_id' => $locked->id, 'departed_by' => $user->id]);

            $this->recordGpsDeviceMovement->handle(
                $locked,
                GpsDeviceMovementType::MaintenanceDeparture,
                GpsDeviceStatus::InMaintenance,
                $user,
                reason: $data['reason'],
                maintenance: $maintenance,
            );

            return $maintenance;
        });
    }

    /**
     * Say why the lock cannot go, as in "HBR142 ya no está Disponible: está Despachado con KIT-000051."
     */
    private function refusal(GpsDevice $gpsDevice): string
    {
        $kit = $gpsDevice->activeAssignment?->kit;
        $status = $gpsDevice->trashed() ? 'Desactivado' : $gpsDevice->status->label();

        return "{$gpsDevice->code} ya no está Disponible: está {$status}".($kit === null ? '.' : " con {$kit->pouch_code}.");
    }
}
