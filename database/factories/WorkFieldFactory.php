<?php

namespace Database\Factories;

use App\Models\WorkField;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkField>
 */
class WorkFieldFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->unique()->words(2, true),
            'is_active' => true,
        ];
    }
}
