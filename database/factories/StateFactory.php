<?php

namespace Database\Factories;

use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<State>
 */
class StateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // A digit keeps it apart from the real codes that the migrations insert, such as PRK.
            'code' => strtoupper(fake()->unique()->bothify('?##')),
            'name' => fake()->unique()->state(),
            'is_active' => true,
        ];
    }
}
