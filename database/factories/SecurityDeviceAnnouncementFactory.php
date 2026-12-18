<?php

namespace Database\Factories;

use App\Models\Provider;
use App\Models\SecurityDeviceAnnouncement;
use App\Models\ShippingLine;
use App\Models\User;
use Database\Factories\Concerns\InTheBranchOfTheSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SecurityDeviceAnnouncement>
 */
class SecurityDeviceAnnouncementFactory extends Factory
{
    use InTheBranchOfTheSession;

    /**
     * Define the model's default state: the reception of a dispatch, with no lots yet. It takes its branch when it is
     * created (T144).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => fn (): int => $this->branchOfTheSession(),
            'shipping_line_id' => ShippingLine::factory(),
            'provider_id' => Provider::factory(),
            'received_at' => fake()->date(),
            'dispatch_number' => fake()->numerify('T001-######'),
            'created_by' => User::factory(),
        ];
    }
}
