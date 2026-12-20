<?php

namespace Database\Factories;

use App\Models\TrainingTranscriptItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingTranscriptItem>
 */
class TrainingTranscriptItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sort_order' => fake()->unique()->numberBetween(1, 500),
            'name' => fake()->unique()->sentence(3),
            'ljm_duration' => fake()->numberBetween(0, 200),
            'unit' => 'J',
            'group' => 'teori',
        ];
    }
}
