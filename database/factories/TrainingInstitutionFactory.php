<?php

namespace Database\Factories;

use App\Models\TrainingInstitution;
use App\Support\NurseProfileLookupCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingInstitution>
 */
class TrainingInstitutionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->unique()->company(),
            'type' => NurseProfileLookupCatalog::KERAJAAN,
            'is_active' => true,
        ];
    }
}
