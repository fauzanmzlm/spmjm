<?php

namespace Database\Factories;

use App\Models\Grade;
use App\Models\ServiceScheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Grade>
 */
class GradeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_scheme_id' => ServiceScheme::factory(),
            'code' => strtoupper(fake()->unique()->bothify('U##??')),
            'name' => fake()->unique()->jobTitle(),
            'ssm_code' => 'U'.fake()->numerify('##'),
            'sspa_code' => 'U'.fake()->numerify('#'),
            'is_active' => true,
        ];
    }
}
