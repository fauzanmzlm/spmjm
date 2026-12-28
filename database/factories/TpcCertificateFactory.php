<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcNurse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<TpcCertificate>
 */
class TpcCertificateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tpc_nurse_id' => TpcNurse::factory(),
            'facility_id' => Facility::factory()->privateHospital(),
            'tpc_no' => fn (array $attributes): string => TpcNurse::query()->findOrFail($attributes['tpc_nurse_id'])->tpc_no,
            'starts_on' => now()->toDateString(),
            'expires_on' => now()->addYearNoOverflow()->subDay()->toDateString(),
            'issued_on' => now()->toDateString(),
            'registrar_name' => 'Pendaftar Ujian',
            'verification_token' => fn (): string => Str::random(32),
        ];
    }

    /**
     * A one-year certificate from the given date.
     */
    public function startingOn(string $date): static
    {
        return $this->state(fn (): array => [
            'starts_on' => $date,
            'expires_on' => Carbon::parse($date)->addYearNoOverflow()->subDay()->toDateString(),
            'issued_on' => $date,
        ]);
    }

    public function elective(): static
    {
        return $this->state(fn (): array => ['is_elective' => true, 'workplace' => 'Hospital Penempatan']);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'cancelled_on' => now()->toDateString(),
            'cancelled_reason' => 'Tamat perkhidmatan.',
        ]);
    }
}
