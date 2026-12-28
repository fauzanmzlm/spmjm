<?php

namespace App\Support\Tpc;

use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Where an application falls outside the 2018 Employment Criteria. These only warn the ministry, they never block.
 */
class CertificateCriteria
{
    private const MIN_AGE = 27;

    /**
     * Highest age and least years of clinical experience, for hospitals and for teaching institutions.
     *
     * @var array<string, array{maxAge: int, experience: int}>
     */
    private const LIMITS = [
        'GLO-1' => ['maxAge' => 55, 'experience' => 3],
        'GLO-2' => ['maxAge' => 60, 'experience' => 5],
    ];

    private const MAX_SERVICE_YEARS = 5;

    /**
     * @return list<string>
     */
    public static function warnings(TpcCertificateApplication $application): array
    {
        if ($application->isElective()) {
            return array_values(array_filter([self::samePersonWarning($application)]));
        }

        return array_values(array_filter([
            self::ageWarning($application),
            ...($application->type === 'NT' ? [self::experienceWarning($application), self::postBasicWarning($application)] : []),
            self::serviceWarning($application),
            self::samePersonWarning($application),
        ]));
    }

    private static function ageWarning(TpcCertificateApplication $application): ?string
    {
        $birthDate = self::birthDate($application);
        $maxAge = self::LIMITS[$application->quota_form]['maxAge'];

        return $birthDate === null || ($birthDate->age >= self::MIN_AGE && $birthDate->age <= $maxAge)
            ? null
            : "Umur {$birthDate->age} tahun. Kriteria: ".self::MIN_AGE." hingga {$maxAge} tahun.";
    }

    private static function experienceWarning(TpcCertificateApplication $application): ?string
    {
        $years = (int) ($application->form_data['pengalaman_tahun'] ?? 0);
        $minimum = self::LIMITS[$application->quota_form]['experience'];

        return $years < $minimum
            ? "Pengalaman klinikal {$years} tahun. Kriteria: sekurang-kurangnya {$minimum} tahun."
            : null;
    }

    private static function postBasicWarning(TpcCertificateApplication $application): ?string
    {
        return blank($application->form_data['pos_basik'] ?? null) ? 'Tiada kursus pos basik. Kriteria: perlu ada.' : null;
    }

    private static function serviceWarning(TpcCertificateApplication $application): ?string
    {
        $firstCertifiedOn = $application->legacy_first_certified_on
            ?? ($application->nurse ?? TpcNurse::findByPassport($application->passport_no, $application->nationality))?->first_certified_on;

        if ($firstCertifiedOn === null) {
            return null;
        }

        [, $expiresOn] = CertificatePeriod::for($application, now());

        return $expiresOn->greaterThanOrEqualTo($firstCertifiedOn->copy()->addYearsNoOverflow(self::MAX_SERVICE_YEARS))
            ? 'Tempoh berkhidmat akan melebihi '.self::MAX_SERVICE_YEARS." tahun. TPC pertama pada {$firstCertifiedOn->format('d/m/Y')}."
            : null;
    }

    /**
     * A nurse who comes back with a new passport is not recognised by its number, and would get a second TPC number.
     */
    private static function samePersonWarning(TpcCertificateApplication $application): ?string
    {
        $birthDate = self::birthDate($application);

        if ($birthDate === null) {
            return null;
        }

        $name = Str::of((string) $application->nurse_name)->squish()->lower()->toString();
        $self = $application->nurse ?? TpcNurse::findByPassport($application->passport_no, $application->nationality);

        $holder = TpcNurse::query()
            ->whereDate('birth_date', $birthDate)
            ->when($self, fn ($query) => $query->whereKeyNot($self->id))
            ->get(['id', 'tpc_no', 'name'])
            ->first(fn (TpcNurse $nurse): bool => Str::of($nurse->name)->squish()->lower()->toString() === $name);

        return $holder
            ? "Nama dan tarikh lahir sama dengan pemegang {$holder->tpc_no}. Pastikan ini bukan orang yang sama dengan pasport baharu."
            : null;
    }

    private static function birthDate(TpcCertificateApplication $application): ?Carbon
    {
        $birthDate = $application->form_data['tarikh_lahir'] ?? null;

        return filled($birthDate) ? Carbon::parse($birthDate) : null;
    }
}
