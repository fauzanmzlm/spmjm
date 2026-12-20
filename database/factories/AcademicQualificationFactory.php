<?php

namespace Database\Factories;

use App\Models\AcademicQualification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicQualification>
 */
class AcademicQualificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->unique()->words(3, true),
            'is_active' => true,
        ];
    }
}
