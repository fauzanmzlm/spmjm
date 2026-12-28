<?php

namespace App\Support\Registration;

use App\Models\NurseLicense;
use App\Support\Workflow\RunningNumber;

/**
 * Numbers of the licences this system issues. Callers hold a lock on the series, so two licences never share one.
 */
class LicenseNumber
{
    public static function next(string $code, int $year): string
    {
        return match ($code) {
            'APC' => self::nextApc($year),
            default => RunningNumber::next('nurse_licenses', 'license_no', "{$code}-{$year}-"),
        };
    }

    /**
     * The board numbers APCs within their year, as in 125990/2026. A number that HR recorded by hand is skipped.
     */
    private static function nextApc(int $year): string
    {
        $last = NurseLicense::query()
            ->where('year', $year)
            ->where('license_no', 'like', "%/{$year}")
            ->whereNotNull('registration_application_id')
            ->orderByRaw('LENGTH(license_no) DESC')
            ->orderByDesc('license_no')
            ->value('license_no');

        $number = max(self::firstApcNumber($year), (int) $last + 1);

        while (NurseLicense::query()->where('year', $year)->where('license_no', "{$number}/{$year}")->exists()) {
            $number++;
        }

        return "{$number}/{$year}";
    }

    /**
     * The first number may be set for one year only, to follow on from the numbers the board gave out before.
     */
    private static function firstApcNumber(int $year): int
    {
        $onlyIn = config('spmjm.registration.first_apc_number_year');

        return $onlyIn === null || (int) $onlyIn === $year ? max(1, (int) config('spmjm.registration.first_apc_number')) : 1;
    }
}
