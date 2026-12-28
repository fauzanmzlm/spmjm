<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\Nurse;
use App\Support\NurseStatusCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Nurse>
 */
class NurseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'staff_no' => fake()->unique()->numerify('S#####'),
            'name' => 'Nur Aisyah '.fake()->unique()->numberBetween(1, 99999),
            'ic_no' => fake()->unique()->numerify('90010114####'),
            'phone' => '012-3000000',
            'email' => fake()->unique()->safeEmail(),
            'mailing_address' => 'No. 1, Jalan Damai, 50450 Kuala Lumpur',
            'current_status' => NurseStatusCatalog::AKTIF,
            'ljm_no' => fake()->unique()->numerify('LJM-#####'),
            'registration_date' => '2015-06-01',
            'requires_tpc' => false,
            'facility_id' => Facility::factory(),
        ];
    }
}
