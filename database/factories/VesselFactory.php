<?php

namespace Database\Factories;

use App\Enums\VesselType;
use App\Models\Vessel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vessel>
 */
class VesselFactory extends Factory
{
    /**
     * Define the model's default state: a vessel with its name in capitals, its kind, its IMO number and its call sign.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => Vessel::normalizeName(fake()->unique()->lastName().' '.fake()->randomElement(['STAR', 'EXPRESS', 'JALAN', 'BAY', 'TRADER'])),
            'type' => fake()->randomElement(VesselType::cases()),
            'imo_number' => fake()->unique()->numerify('9######'),
            'call_sign' => fake()->numerify('#######'),
        ];
    }

    /**
     * A vessel registered by the assignment, with only its name.
     */
    public function onlyName(): static
    {
        return $this->state(fn (): array => ['type' => null, 'imo_number' => null, 'call_sign' => null]);
    }
}
