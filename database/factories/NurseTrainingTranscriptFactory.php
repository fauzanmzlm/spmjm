<?php

namespace Database\Factories;

use App\Models\NurseTrainingTranscript;
use App\Models\TrainingTranscriptItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NurseTrainingTranscript>
 */
class NurseTrainingTranscriptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nurse_id' => 1,
            'training_transcript_item_id' => TrainingTranscriptItem::factory(),
            'recorded_duration' => fake()->numberBetween(0, 200),
        ];
    }
}
