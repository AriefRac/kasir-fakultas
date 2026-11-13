<?php

namespace Database\Factories;

use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName().Str::random(3),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= 'password',
            'account_type' => AccountType::Operational,
            'role' => Role::Kasir,
            'identity_number' => (string) fake()->unique()->numerify('22########'),
            'active_until' => now()->addMonths(6)->toDateString(),
            'status' => UserStatus::Active,
            'must_change_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin, 'identity_number' => null, 'active_until' => null]);
    }

    public function dosen(): static
    {
        return $this->state(['role' => Role::Dosen, 'identity_number' => (string) fake()->unique()->numerify('00########'), 'active_until' => null]);
    }

    public function kasir(): static
    {
        return $this->state(['role' => Role::Kasir]);
    }

    public function portal(): static
    {
        return $this->state(['account_type' => AccountType::Portal, 'role' => null, 'active_until' => null]);
    }

    public function inactive(): static
    {
        return $this->state(['status' => UserStatus::Inactive]);
    }
}
