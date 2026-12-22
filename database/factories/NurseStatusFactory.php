<?php

namespace Database\Factories;

use App\Models\NurseStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NurseStatus>
 */
class NurseStatusFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'name' => fake()->unique()->words(2, true),
            'sort_order' => fake()->numberBetween(10, 99),
            'is_active' => true,
        ];
    }
}
