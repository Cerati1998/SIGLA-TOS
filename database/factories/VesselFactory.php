<?php

namespace Database\Factories;

use App\Models\Vessel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vessel>
 */
class VesselFactory extends Factory
{
    /**
     * Define the model's default state: a vessel with its name in capitals.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => Vessel::normalizeName(fake()->unique()->lastName().' '.fake()->randomElement(['STAR', 'EXPRESS', 'JALAN', 'BAY', 'TRADER'])),
        ];
    }
}
