<?php

namespace Database\Factories;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\Identity;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'identity_id' => Identity::factory(),
            'document_number' => fake()->unique()->numerify('########'),
            'branch_id' => Branch::factory(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Give the user one of the base roles, by its key (H24).
     */
    public function withRole(string $key): static
    {
        return $this->afterCreating(fn (User $user): User => $user->assignRole(Role::query()->where('key', $key)->firstOrFail()));
    }

    /**
     * Give the user a role with only these permissions (H24).
     */
    public function withPermissions(Permission ...$permissions): static
    {
        return $this->afterCreating(function (User $user) use ($permissions): void {
            $role = Role::query()->create(['name' => 'Rol de prueba '.$user->id, 'guard_name' => 'web']);
            $role->givePermissionTo(array_map(fn (Permission $permission): string => $permission->value, $permissions));
            $user->assignRole($role);
        });
    }

    /**
     * Give the user a role with every permission of the intranet, for the tests of a screen that are not about roles.
     */
    public function withAllPermissions(): static
    {
        return $this->afterCreating(function (User $user): void {
            $role = Role::query()->firstOrCreate(['name' => 'Rol de prueba con todos los permisos', 'guard_name' => 'web']);

            if ($role->wasRecentlyCreated) {
                $role->givePermissionTo(array_map(fn (Permission $permission): string => $permission->value, Permission::cases()));
            }

            $user->assignRole($role);
        });
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
