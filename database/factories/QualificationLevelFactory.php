<?php

namespace Database\Factories;

use App\Models\QualificationLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QualificationLevel>
 */
class QualificationLevelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->unique()->words(2, true),
            'sort_order' => fake()->unique()->numberBetween(1, 100),
            'is_active' => true,
        ];
    }
}
