<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\VillageDivision;
use App\Models\User;
use App\Models\Village;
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
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => UserRole::Warga,
            'nik' => fn (array $attributes): ?string => $attributes['role'] === UserRole::Warga
                ? fake()->unique()->numerify('3204############')
                : null,
            'no_hp' => fake()->numerify('08##########'),
            'alamat' => fake()->address(),
            'is_active' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Admin,
        ]);
    }

    public function perangkatDesa(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::PerangkatDesa,
        ]);
    }

    public function kepalaDesa(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::KepalaDesa,
        ]);
    }

    public function bidangUmum(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::BidangUmum,
            'bidang' => VillageDivision::Umum,
        ]);
    }

    public function adminBidang(?VillageDivision $bidang = null): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::AdminBidang,
            'bidang' => $bidang,
        ]);
    }

    public function warga(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Warga,
        ]);
    }

    public function forVillage(Village $village): static
    {
        return $this->state(fn (array $attributes) => [
            'desa_id' => $village->id,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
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
}
