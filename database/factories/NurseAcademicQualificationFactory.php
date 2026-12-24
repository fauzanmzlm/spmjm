<?php

namespace Database\Factories;

use App\Models\AcademicQualification;
use App\Models\NurseAcademicQualification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NurseAcademicQualification>
 */
class NurseAcademicQualificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $qualifiedAt = fake()->date();

        return [
            'nurse_id' => 1,
            'academic_qualification_id' => AcademicQualification::factory(),
            'name' => fake()->words(3, true),
            'year' => (int) substr($qualifiedAt, 0, 4),
            'qualified_at' => $qualifiedAt,
        ];
    }
}
