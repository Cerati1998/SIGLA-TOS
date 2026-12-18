<?php

namespace Database\Factories;

use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Enums\GpsTripReportStatus;
use App\Models\Certification;
use App\Models\GpsDeviceAssignment;
use App\Models\GpsDeviceMovement;
use App\Models\GpsTripReport;
use App\Models\User;
use Database\Factories\Concerns\InTheBranchOfTheSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GpsTripReport>
 */
class GpsTripReportFactory extends Factory
{
    use InTheBranchOfTheSession;

    /**
     * Define the model's default state: the report of a finished trip that is being asked.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => fn (): int => $this->branchOfTheSession(),
            'certification_id' => Certification::factory(),
            'gps_device_assignment_id' => fn (array $attributes): int => GpsDeviceAssignment::factory()->create([
                'kit_id' => Certification::query()->whereKey($attributes['certification_id'])->value('kit_id'),
                'monitoring_asset_id' => fake()->unique()->numberBetween(1, 999999),
                'released_at' => now(),
            ])->id,
            'installation_movement_id' => fn (array $attributes): int => $this->movement($attributes, GpsDeviceMovementType::Installation, GpsDeviceStatus::Dispatched, GpsDeviceStatus::Installed),
            'removal_movement_id' => fn (array $attributes): int => $this->movement($attributes, GpsDeviceMovementType::ManualRemoval, GpsDeviceStatus::Installed, GpsDeviceStatus::Removed),
            'status' => GpsTripReportStatus::Pending,
            'request_number' => 1,
            'requested_at' => now(),
        ];
    }

    /**
     * Leave the movement that starts or ends the trip.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function movement(array $attributes, GpsDeviceMovementType $type, GpsDeviceStatus $from, GpsDeviceStatus $to): int
    {
        return GpsDeviceMovement::query()->create([
            'gps_device_id' => GpsDeviceAssignment::query()->whereKey($attributes['gps_device_assignment_id'])->value('gps_device_id'),
            'gps_device_assignment_id' => $attributes['gps_device_assignment_id'],
            'type' => $type,
            'from_status' => $from,
            'to_status' => $to,
            'origin' => $type === GpsDeviceMovementType::Installation ? GpsDeviceMovementOrigin::Confirmed : GpsDeviceMovementOrigin::Manual,
            'certification_id' => $attributes['certification_id'],
            'user_id' => User::factory()->create()->id,
        ])->id;
    }
}
