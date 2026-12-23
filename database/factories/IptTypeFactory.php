<?php

namespace Database\Factories;

use App\Models\IptType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IptType>
 */
class IptTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->unique()->word(),
            'is_active' => true,
        ];
    }
}
