<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('FAC-####')),
            'name' => 'Hospital '.fake()->unique()->city(),
            'state_id' => State::factory(),
            'type' => 'hospital',
            'sector' => 'perubatan',
            'hospital_category' => 'pakar_minor',
            'is_active' => true,
        ];
    }

    public function pkd(): static
    {
        return $this->state(fn (): array => [
            'name' => 'PKD '.fake()->unique()->city(),
            'type' => 'pkd',
            'sector' => 'kesihatan_awam',
            'hospital_category' => null,
        ]);
    }

    public function clinicUnder(Facility $pkd): static
    {
        return $this->state(fn (): array => [
            'name' => 'Klinik Kesihatan '.fake()->unique()->city(),
            'state_id' => $pkd->state_id,
            'parent_id' => $pkd->id,
            'type' => 'klinik_kesihatan',
            'sector' => 'kesihatan_awam',
            'hospital_category' => null,
        ]);
    }

    public function privateHospital(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Hospital Swasta '.fake()->unique()->city(),
            'type' => 'hospital',
            'ownership' => 'swasta',
        ]);
    }

    public function college(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Kolej '.fake()->unique()->city(),
            'type' => 'institusi_pengajian',
            'ownership' => 'swasta',
        ]);
    }
}
