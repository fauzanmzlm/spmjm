<?php

namespace App\Support\Registration;

use App\Models\Nurse;
use App\Models\NurseLicense;
use Illuminate\Support\Collection;

/**
 * Which years a nurse may apply an APC for, and in which category. Cancelled licences never count.
 */
class ApcYears
{
    public const FIRST = 'pertama';

    public const RENEWAL = 'pembaharuan';

    public const FROM_RON = 'pemegang_ron';

    public const LAPSED = 'tidak_aktif';

    public const NEW_EMPLOYER = 'tukar_majikan';

    /**
     * @var array<string, string>
     */
    public const LABELS = [
        self::FIRST => 'Kali pertama',
        self::RENEWAL => 'Pembaharuan',
        self::FROM_RON => 'Pemegang RON',
        self::LAPSED => 'Tidak aktif',
        self::NEW_EMPLOYER => 'Tukar majikan',
    ];

    /**
     * Month in which next year's applications open.
     */
    private const OPENS_IN_MONTH = 3;

    /**
     * This year unless its APC is held already, and next year from 1 March for whoever holds this year's.
     *
     * @return list<int>
     */
    public static function available(Nurse $nurse): array
    {
        $thisYear = now()->year;
        $holdsThisYear = self::covering($nurse, 'APC', $thisYear)->isNotEmpty();

        return array_values(array_filter([
            self::isOpen($nurse, $thisYear) ? $thisYear : null,
            $holdsThisYear && now()->month >= self::OPENS_IN_MONTH && self::isOpen($nurse, $thisYear + 1) ? $thisYear + 1 : null,
        ]));
    }

    /**
     * Why no year is open at all.
     */
    public static function closedReason(Nurse $nurse): string
    {
        $thisYear = now()->year;
        $nextYear = $thisYear + 1;

        return self::covering($nurse, 'APC', $nextYear)->isNotEmpty()
            ? "APC {$nextYear} anda sudah diluluskan."
            : "APC {$thisYear} anda masih sah. Permohonan APC {$nextYear} dibuka pada 1 Mac {$thisYear}.";
    }

    /**
     * The declared year is that of a last APC which is not on record.
     */
    public static function category(Nurse $nurse, int $year, ?int $declaredYear = null): string
    {
        return match (true) {
            self::isHeldElsewhere($nurse, $year) => self::NEW_EMPLOYER,
            self::covering($nurse, 'RON', $year)->isNotEmpty() => self::FROM_RON,
            self::covering($nurse, 'APC', $year - 1)->isNotEmpty(), $declaredYear === $year - 1 => self::RENEWAL,
            self::covering($nurse, 'RON', $year - 1)->isNotEmpty() => self::FROM_RON,
            self::licenses($nurse, 'APC', 'RON')->isNotEmpty(), $declaredYear !== null => self::LAPSED,
            default => self::FIRST,
        };
    }

    /**
     * Whether the applicant has to tell about their last APC because the record does not show last year's.
     */
    public static function asksForLastApc(Nurse $nurse, int $year): bool
    {
        return self::covering($nurse, 'APC', $year - 1)->isEmpty()
            && ! in_array(self::category($nurse, $year), [self::NEW_EMPLOYER, self::FROM_RON], true);
    }

    /**
     * Licences of one type in force during the year.
     *
     * @return Collection<int, NurseLicense>
     */
    public static function covering(Nurse $nurse, string $code, int $year): Collection
    {
        return self::licenses($nurse, $code)->filter(fn (NurseLicense $license): bool => $license->coversYear($year));
    }

    /**
     * An APC names one workplace, so one issued for another facility leaves the year open.
     */
    private static function isOpen(Nurse $nurse, int $year): bool
    {
        return self::covering($nurse, 'APC', $year)->isEmpty() || self::isHeldElsewhere($nurse, $year);
    }

    private static function isHeldElsewhere(Nurse $nurse, int $year): bool
    {
        $held = self::covering($nurse, 'APC', $year);

        return $held->isNotEmpty() && $held->every(
            fn (NurseLicense $license): bool => $license->facility_id !== null && $license->facility_id !== $nurse->facility_id,
        );
    }

    /**
     * @return Collection<int, NurseLicense>
     */
    private static function licenses(Nurse $nurse, string ...$codes): Collection
    {
        return $nurse->loadMissing('licenses.licenseType')->licenses->filter(
            fn (NurseLicense $license): bool => in_array($license->licenseType?->code, $codes, true) && ! $license->isCancelled(),
        );
    }
}
