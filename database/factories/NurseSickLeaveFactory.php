<?php

namespace Database\Factories;

use App\Models\NurseSickLeave;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NurseSickLeave>
 */
class NurseSickLeaveFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedOn = fake()->date();

        return [
            'nurse_id' => 1,
            'description' => fake()->sentence(),
            'started_on' => $startedOn,
            'ended_on' => $startedOn,
            'duration_days' => 1,
        ];
    }
}
