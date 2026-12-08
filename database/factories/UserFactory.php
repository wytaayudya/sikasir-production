<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Sikasir@2026'),
            'role' => 'kasir',
            'access_scope' => 'both',
            'distributor_id' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function kasir(string $accessScope = 'both'): static
    {
        return $this->state(fn () => [
            'role' => 'kasir',
            'access_scope' => $accessScope,
        ]);
    }

    public function distributor(?int $distributorId = null): static
    {
        return $this->state(fn () => [
            'role' => 'distributor',
            'distributor_id' => $distributorId,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => 'admin',
            'distributor_id' => null,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
