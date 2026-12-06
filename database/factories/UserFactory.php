<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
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
            'email_verified_at' => now(),
            'password' => static::$password ??= 'password',
            'role' => User::ROLE_CUSTOMER,
            'tgl_lahir' => fake()->date('Y-m-d', '-18 years'),
            'no_hp' => '628'.fake()->numberBetween(100000000, 999999999),
            'provinsi' => fake()->randomElement(['DKI Jakarta', 'Jawa Barat', 'Bali', 'Sumatera Utara']),
            'kota' => fake()->city(),
            'kecamatan' => fake()->streetName(),
            'alamat' => fake()->address(),
            'kode_pos' => fake()->numerify('#####'),
            'referral_code' => null,
            'referred_by' => null,
            'has_seen_tour' => false,
            'is_migrated' => false,
            'last_login' => null,
            'remember_token' => Str::random(10),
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
     * Indicate that the user is an admin.
     */
    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_ADMIN,
        ]);
    }
}
