<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\TpcQuota;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<TpcQuota>
 */
class TpcQuotaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'facility_id' => Facility::factory()->privateHospital(),
            'letter_no' => fake()->unique()->bothify('TPC-NK-2024-####'),
            'count' => 10,
            'starts_on' => now()->toDateString(),
            'expires_on' => now()->addYears(3)->subDay()->toDateString(),
        ];
    }

    /**
     * A three-year period ending on the given date.
     */
    public function expiringOn(string $date): static
    {
        return $this->state(fn (): array => [
            'starts_on' => Carbon::parse($date)->subYears(3)->addDay()->toDateString(),
            'expires_on' => $date,
        ]);
    }
}
