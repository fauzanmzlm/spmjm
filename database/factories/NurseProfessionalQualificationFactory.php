<?php

namespace Database\Factories;

use App\Models\NurseProfessionalQualification;
use App\Models\QualificationLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NurseProfessionalQualification>
 */
class NurseProfessionalQualificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $qualifiedAt = fake()->date();

        return [
            'nurse_id' => 1,
            'qualification_level_id' => QualificationLevel::factory(),
            'name' => fake()->words(2, true),
            'field' => fake()->optional()->words(2, true),
            'year' => (int) substr($qualifiedAt, 0, 4),
            'qualified_at' => $qualifiedAt,
        ];
    }
}
