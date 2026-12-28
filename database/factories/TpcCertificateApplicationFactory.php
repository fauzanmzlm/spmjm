<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An NT draft of a private hospital for a nurse who has never held a TPC.
 *
 * @extends Factory<TpcCertificateApplication>
 */
class TpcCertificateApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'NT',
            'quota_form' => 'GLO-1',
            'facility_id' => Facility::factory()->privateHospital(),
            'status' => TpcCertificateApplication::STATUS_DRAFT,
            'nurse_name' => 'Maria Santos '.fake()->unique()->numberBetween(1, 99999),
            'passport_no' => fake()->unique()->regexify('P[0-9]{7}[A-Z]'),
            'nationality' => 'Filipina',
        ];
    }

    /**
     * A renewal of a nurse on record, or of an older certificate when no nurse is given.
     */
    public function renewal(?TpcNurse $nurse = null): static
    {
        return $this->state(fn (): array => $nurse ? [
            'type' => 'RT',
            'tpc_nurse_id' => $nurse->id,
            'nurse_name' => $nurse->name,
            'passport_no' => $nurse->passport_no,
            'nationality' => $nurse->nationality,
        ] : [
            'type' => 'RT',
            'legacy_tpc_no' => 'T4321',
            'legacy_expires_on' => now()->addMonths(2)->toDateString(),
            'legacy_first_certified_on' => now()->subYears(2)->toDateString(),
        ]);
    }

    public function withStatus(string $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            ...($status === TpcCertificateApplication::STATUS_DRAFT ? [] : [
                'reference_no' => "TPC-{$attributes['type']}-2026-".fake()->unique()->numberBetween(5000, 9999),
                'submitted_at' => now(),
            ]),
        ]);
    }
}
