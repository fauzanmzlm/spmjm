<?php

namespace Database\Factories;

use App\Models\Nurse;
use App\Models\RegistrationApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A draft for next year's APC.
 *
 * @extends Factory<RegistrationApplication>
 */
class RegistrationApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kind' => 'NA',
            'nurse_id' => Nurse::factory(),
            'status' => RegistrationApplication::STATUS_DRAFT,
            'year' => now()->year + 1,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (RegistrationApplication $application): void {
            $nurse = $application->nurse;

            $application->facility_id ??= $nurse->facility_id;
            $application->nurse_name ??= $nurse->name;
            $application->ic_no ??= $nurse->ic_no;
            $application->ljm_no ??= $nurse->ljm_no;
        });
    }

    public function ron(int $years = 1): static
    {
        return $this->state(fn (): array => ['kind' => 'NR', 'year' => now()->year, 'years' => $years]);
    }

    public function withStatus(string $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            ...($status === RegistrationApplication::STATUS_DRAFT ? [] : [
                'reference_no' => "PA-{$attributes['kind']}-".now()->year.'-'.fake()->unique()->numberBetween(5000, 9999),
                'submitted_at' => now(),
            ]),
        ]);
    }
}
