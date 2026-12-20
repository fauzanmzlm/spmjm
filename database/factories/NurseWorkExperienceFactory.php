<?php

namespace Database\Factories;

use App\Models\JobTitle;
use App\Models\NurseWorkExperience;
use App\Models\WorkField;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NurseWorkExperience>
 */
class NurseWorkExperienceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nurse_id' => 1,
            'started_on' => fake()->date(),
            'ended_on' => fake()->optional()->date(),
            'work_field_id' => WorkField::factory(),
            'job_title_id' => JobTitle::factory(),
        ];
    }
}
