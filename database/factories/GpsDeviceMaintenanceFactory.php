<?php

namespace Database\Factories;

use App\Enums\GpsDeviceStatus;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMaintenance;
use App\Models\User;
use Database\Factories\Concerns\InTheBranchOfTheSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GpsDeviceMaintenance>
 */
class GpsDeviceMaintenanceFactory extends Factory
{
    use InTheBranchOfTheSession;

    /**
     * Define the model's default state: an open maintenance.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => fn (): int => $this->branchOfTheSession(),
            'gps_device_id' => GpsDevice::factory()->state(['status' => GpsDeviceStatus::InMaintenance]),
            'provider_id' => null,
            'departed_on' => GpsDeviceMaintenance::today(),
            'expected_return_on' => null,
            'reason' => 'Cambio de batería',
            'departed_by' => User::factory(),
        ];
    }
}
