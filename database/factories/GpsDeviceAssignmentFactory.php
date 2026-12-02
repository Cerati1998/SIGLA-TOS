<?php

namespace Database\Factories;

use App\Enums\GpsDeviceDestination;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\Kit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GpsDeviceAssignment>
 */
class GpsDeviceAssignmentFactory extends Factory
{
    /**
     * Define the model's default state: an active assignment of a dispatched device to a kit.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gps_device_id' => GpsDevice::factory()->dispatched(),
            'destination' => GpsDeviceDestination::Kit,
            'kit_id' => Kit::factory(),
            'kit_dispatch_id' => null,
            'released_at' => null,
        ];
    }
}
