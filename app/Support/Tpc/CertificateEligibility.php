<?php

namespace App\Support\Tpc;

use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * When a facility may apply for a new certificate (NT) or a renewal (RT), and for whom. A certificate held elsewhere is
 * reported without naming the other facility.
 */
class CertificateEligibility
{
    public const NOT_ELIGIBLE = 'Fasiliti ini tidak layak memohon TPC.';

    private const HELD_ELSEWHERE = 'Jururawat ini masih ada sijil TPC aktif atau permohonan yang sedang berjalan.';

    private const ON_RECORD = 'Jururawat atau no. TPC ini sudah ada dalam sistem.';

    private const RENEWAL_OPENS_MONTHS = 4;

    /**
     * Why the facility cannot start this type of application today, or null when it can.
     */
    public static function facilityBlock(?Facility $facility, string $type): ?string
    {
        return self::quotaBlock($facility, needsPlace: $type === 'NT');
    }

    /**
     * Why this facility cannot renew the nurse's certificate today, or null when it can.
     */
    public static function renewalBlock(Facility $facility, TpcNurse $nurse, ?TpcCertificateApplication $except = null): ?string
    {
        $latest = $nurse->certificates()->whereBelongsTo($facility)->orderByDesc('expires_on')->first();

        return match (true) {
            $latest === null => 'Jururawat ini tiada sijil di fasiliti ini. Gunakan Pendaftaran Baharu TPC.',
            $latest->cancelled_on !== null => 'Sijil jururawat ini telah dibatalkan. Gunakan Pendaftaran Baharu TPC.',
            self::isCertifiedElsewhere($nurse, $facility) || self::hasRunningApplication($nurse->passport_no, $nurse->nationality, $nurse, $except) => self::HELD_ELSEWHERE,
            default => self::tooEarlyBlock($latest->expires_on),
        };
    }

    /**
     * Whether to offer this user a renewal of this very certificate. A nurse's earlier certificates are left alone.
     */
    public static function canRenew(?User $user, TpcCertificate $certificate): bool
    {
        return ($user?->isRole('fasiliti') ?? false)
            && $user->facility_id === $certificate->facility_id
            && $certificate->cancelled_on === null
            && self::tooEarlyBlock($certificate->expires_on) === null
            && $certificate->nurse->certificates()->where('facility_id', $certificate->facility_id)->max('id') === $certificate->id
            && self::renewalBlock($certificate->facility, $certificate->nurse) === null;
    }

    /**
     * Nurses whose certificate at this facility can be renewed today.
     *
     * @return Collection<int, TpcNurse>
     */
    public static function renewableNurses(Facility $facility): Collection
    {
        return TpcNurse::query()
            ->whereHas('certificates', fn (Builder $certificate): Builder => $certificate
                ->whereBelongsTo($facility)
                ->whereNull('cancelled_on')
                ->whereDate('expires_on', '<=', today()->addMonths(self::RENEWAL_OPENS_MONTHS)))
            ->orderBy('name')
            ->get()
            ->filter(fn (TpcNurse $nurse): bool => self::renewalBlock($facility, $nurse) === null)
            ->values();
    }

    /**
     * Why the filled-in application cannot be submitted, or null when it can. Checked again when the certificate is
     * generated, because a quota may end while the application is being processed.
     */
    public static function submissionBlock(TpcCertificateApplication $application): ?string
    {
        return self::nurseBlock($application) ?? self::placeBlock($application);
    }

    /**
     * Whether the quota has room for this application.
     */
    private static function placeBlock(TpcCertificateApplication $application): ?string
    {
        return self::quotaBlock($application->facility, self::needsPlace($application), $application);
    }

    private static function quotaBlock(?Facility $facility, bool $needsPlace, ?TpcCertificateApplication $except = null): ?string
    {
        if (! $facility?->is_active || $facility->quotaForm() === null) {
            return self::NOT_ELIGIBLE;
        }

        if (TpcQuota::currentFor($facility->id) === null) {
            return 'Tiada kuota JTWA aktif. Mohon kuota dahulu.';
        }

        if (! $needsPlace) {
            return null;
        }

        $slots = CertificateSlots::for($facility, $except);

        return $slots->remaining() === 0
            ? "Kuota penuh: {$slots->used} daripada {$slots->quota} digunakan. Mohon Penambahan Kuota dahulu."
            : null;
    }

    /**
     * A renewal keeps the place of its running certificate. One that has ended gave its place back, and one issued
     * before this system existed was never counted.
     */
    private static function needsPlace(TpcCertificateApplication $application): bool
    {
        return $application->type === 'NT'
            || $application->nurse === null
            || $application->nurse->certificates()->inForce()->where('facility_id', $application->facility_id)->doesntExist();
    }

    /**
     * Whether this person can have a certificate at this facility. Checked again on approval, because someone may have
     * been put on record while the application was waiting.
     */
    public static function nurseBlock(TpcCertificateApplication $application): ?string
    {
        $onRecord = TpcNurse::findByPassport($application->passport_no, $application->nationality);

        return match (true) {
            $application->type === 'NT' => self::newCertificateBlock($application, $onRecord),
            $application->nurse === null => self::legacyRenewalBlock($application, $onRecord),
            $onRecord !== null && ! $onRecord->is($application->nurse) => 'No. pasport ini sudah direkod untuk jururawat lain.',
            default => self::renewalBlock($application->facility, $application->nurse, $application),
        };
    }

    private static function newCertificateBlock(TpcCertificateApplication $application, ?TpcNurse $nurse): ?string
    {
        return match (true) {
            self::hasRunningApplication($application->passport_no, $application->nationality, $nurse, $application) => self::HELD_ELSEWHERE,
            $nurse === null => null,
            self::isCertifiedElsewhere($nurse, $application->facility) => self::HELD_ELSEWHERE,
            $nurse->certificates()->inForce()->exists() => 'Jururawat ini sudah ada sijil di fasiliti ini. Gunakan Pembaharuan TPC.',
            default => null,
        };
    }

    private static function legacyRenewalBlock(TpcCertificateApplication $application, ?TpcNurse $nurse): ?string
    {
        $isNumberTaken = TpcNurse::query()->where('tpc_no', $application->legacy_tpc_no)->exists()
            || TpcCertificateApplication::query()->running()->whereKeyNot($application->id)->where('legacy_tpc_no', $application->legacy_tpc_no)->exists();

        return match (true) {
            $nurse !== null || $isNumberTaken => self::ON_RECORD,
            self::hasRunningApplication($application->passport_no, $application->nationality, null, $application) => self::HELD_ELSEWHERE,
            default => self::tooEarlyBlock($application->legacy_expires_on),
        };
    }

    private static function isCertifiedElsewhere(TpcNurse $nurse, Facility $facility): bool
    {
        return TpcCertificate::query()->inForce()->whereBelongsTo($nurse, 'nurse')->where('facility_id', '!=', $facility->id)->exists();
    }

    /**
     * Looks for the person as well as the passport number, because a renewal may carry a new one.
     */
    private static function hasRunningApplication(string $passportNo, string $nationality, ?TpcNurse $nurse, ?TpcCertificateApplication $except): bool
    {
        return TpcCertificateApplication::query()
            ->running()
            ->when($except, fn (Builder $query): Builder => $query->whereKeyNot($except->getKey()))
            ->where(fn (Builder $person): Builder => $person
                ->where(fn (Builder $passport): Builder => $passport->where('passport_no', $passportNo)->where('nationality', $nationality))
                ->when($nurse, fn (Builder $record): Builder => $record->orWhere('tpc_nurse_id', $nurse->id)))
            ->exists();
    }

    private static function tooEarlyBlock(CarbonInterface $expiresOn): ?string
    {
        $opensOn = $expiresOn->copy()->subMonthsNoOverflow(self::RENEWAL_OPENS_MONTHS);

        return $opensOn->isAfter(today())
            ? "Pembaharuan dibuka pada {$opensOn->format('d/m/Y')}, ".self::RENEWAL_OPENS_MONTHS.' bulan sebelum sijil tamat.'
            : null;
    }
}
