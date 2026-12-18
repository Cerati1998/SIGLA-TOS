<?php

namespace Database\Factories;

use App\Models\KitDispatch;
use App\Models\User;
use App\Models\Worker;
use Database\Factories\Concerns\InTheBranchOfTheSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KitDispatch>
 */
class KitDispatchFactory extends Factory
{
    use InTheBranchOfTheSession;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => fn (): int => $this->branchOfTheSession(),
            'receiver_id' => Worker::factory(),
            'created_by' => User::factory(),
        ];
    }
}
