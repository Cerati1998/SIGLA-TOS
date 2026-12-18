<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Provider;
use App\Models\SecurityDeviceAnnouncement;
use App\Models\ShippingLine;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SecurityDeviceAnnouncement>
 */
class SecurityDeviceAnnouncementFactory extends Factory
{
    /**
     * Define the model's default state: the reception of a dispatch, with no lots yet, in the branch of the session
     * (T143) or, with nobody signed in, in the branch of who entered it.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shipping_line_id' => ShippingLine::factory(),
            'provider_id' => Provider::factory(),
            'received_at' => fake()->date(),
            'dispatch_number' => fake()->numerify('T001-######'),
            'created_by' => User::factory(),
            'branch_id' => fn (array $attributes): int => Branch::currentId() ?: User::query()->findOrFail((int) $attributes['created_by'])->branch_id,
        ];
    }
}
