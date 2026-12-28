<?php

namespace Database\Factories;

use App\Models\ApcType;
use App\Models\LicenseType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NurseLicense>
 */
class NurseLicenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nurse_id' => Nurse::factory(),
            'license_type_id' => $this->typeId('APC', 'Sijil Amalan Perawat'),
            'license_no' => fake()->unique()->numerify('APC-1####'),
            'status' => NurseLicense::STATUS_ACTIVE,
        ];
    }

    /**
     * An APC issued in good time for one calendar year.
     */
    public function apc(int $year): static
    {
        return $this->state(fn (): array => [
            'license_no' => fake()->unique()->numerify("APC-{$year}-9###"),
            'issued_at' => ($year - 1).'-09-01',
            'starts_at' => "{$year}-01-01",
            'expires_at' => "{$year}-12-31",
            'year' => $year,
            'apc_type_id' => ApcType::query()->where('code', 'JB')->value('id'),
        ]);
    }

    public function ron(int $fromYear, int $years = 1): static
    {
        return $this->state(fn (): array => [
            'license_type_id' => $this->typeId('RON', 'Pengekalan Nama (RON)'),
            'license_no' => fake()->unique()->numerify("RON-{$fromYear}-9###"),
            'issued_at' => "{$fromYear}-02-01",
            'starts_at' => "{$fromYear}-02-01",
            'expires_at' => ($fromYear + $years - 1).'-12-31',
            'year' => $fromYear,
        ]);
    }

    private function typeId(string $code, string $name): int
    {
        return LicenseType::query()->firstOrCreate(['code' => $code], ['name' => $name])->id;
    }
}
