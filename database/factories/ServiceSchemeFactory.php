<?php

namespace Database\Factories;

use App\Models\ServiceScheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceScheme>
 */
class ServiceSchemeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('????')),
            'name' => fake()->unique()->jobTitle(),
            'is_active' => true,
        ];
    }
}
