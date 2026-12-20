<?php

namespace Database\Factories;

use App\Models\NurseEmployer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NurseEmployer>
 */
class NurseEmployerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nurse_id' => 1,
            'employer_name' => fake()->company(),
            'valid_from' => fake()->date(),
            'expires_at' => fake()->date(),
        ];
    }
}
