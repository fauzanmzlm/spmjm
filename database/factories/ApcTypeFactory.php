<?php

namespace Database\Factories;

use App\Models\ApcType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApcType>
 */
class ApcTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('??')),
            'name' => fake()->unique()->words(2, true),
            'is_active' => true,
        ];
    }
}
