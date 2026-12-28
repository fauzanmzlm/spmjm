<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\Nurse;
use App\Models\User;
use App\Models\Ward;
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
            'is_active' => true,
        ];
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

    /**
     * Account of a private hospital or institution that applies for foreign nurse quotas.
     */
    public function facilityUser(?Facility $facility): static
    {
        return $this->state(fn (): array => [
            'role' => 'fasiliti',
            'facility_id' => $facility?->id,
            'state_id' => $facility?->state_id,
        ]);
    }

    public function unitTpc(): static
    {
        return $this->state(fn (): array => ['role' => 'unit_tpc']);
    }

    public function registrar(): static
    {
        return $this->state(fn (): array => ['role' => 'pendaftar']);
    }

    public function unitApc(): static
    {
        return $this->state(fn (): array => ['role' => 'unit_apc']);
    }

    /**
     * The nurse's own account.
     */
    public function nurseUser(Nurse $nurse): static
    {
        return $this->state(fn (): array => ['role' => 'nurse', 'nurse_id' => $nurse->id]);
    }

    public function matron(Ward $ward): static
    {
        return $this->state(fn (): array => ['role' => 'matron', 'ward_id' => $ward->id]);
    }

    /**
     * HR of one facility, or of the whole ministry when none is given.
     */
    public function hr(?Facility $facility = null): static
    {
        return $this->state(fn (): array => [
            'role' => 'hr',
            'facility_id' => $facility?->id,
            'state_id' => $facility?->state_id,
        ]);
    }
}
