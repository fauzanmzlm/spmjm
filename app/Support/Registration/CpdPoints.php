<?php

namespace App\Support\Registration;

use App\Models\Nurse;
use App\Models\RegistrationApplication;
use Carbon\CarbonImmutable;

/**
 * CPD points a renewal needs. Until myCPD is connected, the applicant may add points that are not on record yet, which
 * the employer checks against the CPD-LB form.
 */
class CpdPoints
{
    public const REQUIRED = 20;

    /**
     * First and last day on which courses count for the APC of the given year.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function window(int $year): array
    {
        return [CarbonImmutable::create($year - 2, 9, 1), CarbonImmutable::create($year - 1, 8, 31)];
    }

    public static function recorded(Nurse $nurse, int $year): int
    {
        [$from, $to] = self::window($year);

        return (int) $nurse->cpdRecords()
            ->where('status', 'sah')
            ->whereDate('completed_at', '>=', $from->toDateString())
            ->whereDate('completed_at', '<=', $to->toDateString())
            ->sum('points');
    }

    /**
     * Nurses who joined the register during the window have not had the time to collect points.
     */
    public static function isRequired(RegistrationApplication $application): bool
    {
        return $application->category === ApcYears::RENEWAL
            && ! $application->nurse->registration_date?->gte(self::window($application->year)[0]);
    }

    public static function total(RegistrationApplication $application): int
    {
        return self::recorded($application->nurse, $application->year) + (int) ($application->form_data['mata_tambahan'] ?? 0);
    }
}
