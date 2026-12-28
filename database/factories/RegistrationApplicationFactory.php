<?php

namespace Database\Factories;

use App\Models\ApcType;
use App\Models\Nurse;
use App\Models\RegistrationApplication;
use App\Support\Registration\ApplicationKind;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Storage;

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

    /**
     * Every field and attachment filled in, with small files on the private disk. Tests that use this state must fake
     * that disk, and give the nurse their licences first because the category follows from them.
     *
     * @param  array<string, mixed>  $formData
     */
    public function ready(array $formData = []): static
    {
        return $this
            ->state(fn (): array => ['declaration_accepted' => true])
            ->afterCreating(function (RegistrationApplication $application) use ($formData): void {
                $kind = ApplicationKind::for($application->kind);
                $application->fill([
                    'apc_type_id' => $application->apc_type_id ?? ApcType::query()->where('code', 'JB')->value('id'),
                    'form_data' => [
                        ...$kind->defaults($application->nurse)['form_data'],
                        ...($application->kind === 'NA' ? ['jawatan' => 'Jururawat U9', 'mata_tambahan' => 22] : ['sebab' => 'pesara']),
                        'pernah_tatatertib' => 'tidak',
                        ...$formData,
                    ],
                ]);
                $application->fill($kind->snapshot($application));

                $required = array_keys(array_filter($kind->attachments($application), fn (array $attachment): bool => $attachment['isRequired']));
                $paths = array_combine($required, array_map(fn (string $name): array => ["{$application->storageDirectory()}/{$name}.pdf"], $required));
                $names = array_map(fn (array $files): array => [$files[0] => 'Fail '.basename($files[0])], $paths);

                foreach ($paths as [$path]) {
                    Storage::disk('local')->put($path, '%PDF-1.4 '.basename($path));
                }

                $application->fill(['attachments' => $paths, 'attachment_names' => $names])->save();
            });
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
