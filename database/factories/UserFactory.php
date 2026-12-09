<?php

namespace Database\Factories;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => UserRole::Registration->value,
            'assigned_station' => Station::Registration->value,
            'station' => Station::Registration->deskLabel(),
            'duty_status' => 'on_duty',
            'is_active' => true,
            'allowed_ip' => null,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            /* @chisel-2fa */
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            /* @end-chisel-2fa */
        ];
    }

    public function admin(): static
    {
        return $this->withRole(UserRole::Admin);
    }

    public function withRole(UserRole|string $role, ?string $station = null): static
    {
        $enum = $role instanceof UserRole ? $role : UserRole::from($role);
        $stationEnum = $enum->station();

        return $this->state(fn (array $attributes) => [
            'role' => $enum->value,
            'assigned_station' => $stationEnum?->value,
            'station' => $station ?? $enum->defaultStation(),
        ]);
    }

    public function offDuty(): static
    {
        return $this->state(fn (array $attributes) => [
            'duty_status' => 'off_duty',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /* @chisel-2fa */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
    /* @end-chisel-2fa */
}
