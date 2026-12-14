<?php

namespace Database\Factories;

use App\Models\Vessel;
use App\Models\VesselCall;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VesselCall>
 */
class VesselCallFactory extends Factory
{
    /**
     * Define the model's default state: a voyage of a vessel with its ETA.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vessel_id' => Vessel::factory(),
            'voyage' => fake()->unique()->numerify('###').fake()->randomElement(['N', 'S', 'E', 'W']),
            'eta' => fake()->dateTimeBetween('-1 month', '+1 month')->format('Y-m-d'),
        ];
    }

    /**
     * A call registered by the assignment, still without its ETA.
     */
    public function withoutEta(): static
    {
        return $this->state(fn (): array => ['eta' => null]);
    }
}
