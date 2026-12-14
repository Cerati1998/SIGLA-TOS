<?php

namespace Database\Factories;

use App\Models\SecurityDeviceType;
use App\Models\ShippingReportSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingReportSection>
 */
class ShippingReportSectionFactory extends Factory
{
    /**
     * Define the model's default state: an active section at the end of the order.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'security_device_type_id' => SecurityDeviceType::factory(),
            'sort_order' => fn (): int => (int) ShippingReportSection::query()->max('sort_order') + 1,
        ];
    }

    /**
     * A deactivated section, out of the order.
     */
    public function trashed(): static
    {
        return $this->state(fn (): array => ['sort_order' => null, 'deleted_at' => now()]);
    }
}
