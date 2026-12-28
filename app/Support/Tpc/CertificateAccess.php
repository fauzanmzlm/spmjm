<?php

namespace App\Support\Tpc;

use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Who may see which certificate applications and certificates. The same people as for quotas: facilities see their own,
 * the ministry sees everything except drafts.
 */
class CertificateAccess
{
    public static function canViewModule(?User $user): bool
    {
        return QuotaAccess::canViewModule($user);
    }

    /**
     * @param  Builder<TpcCertificateApplication>  $query
     * @return Builder<TpcCertificateApplication>
     */
    public static function applications(Builder $query, ?User $user): Builder
    {
        return self::limited($query, $user)
            ->when(! $user?->isRole('fasiliti'), fn (Builder $sent): Builder => $sent->where('status', '!=', TpcCertificateApplication::STATUS_DRAFT));
    }

    /**
     * @param  Builder<TpcCertificate>  $query
     * @return Builder<TpcCertificate>
     */
    public static function certificates(Builder $query, ?User $user): Builder
    {
        return self::limited($query, $user);
    }

    public static function canView(?User $user, TpcCertificateApplication $application): bool
    {
        return self::applications(TpcCertificateApplication::query(), $user)->whereKey($application->getKey())->exists();
    }

    public static function canViewCertificate(?User $user, TpcCertificate $certificate): bool
    {
        return self::certificates(TpcCertificate::query(), $user)->whereKey($certificate->getKey())->exists();
    }

    /**
     * Attachments, the card and the letter all show the full passport number, which auditors only see masked.
     */
    public static function canOpenFiles(?User $user, TpcCertificateApplication $application): bool
    {
        return self::canView($user, $application) && ! $user->isRole('auditor');
    }

    /**
     * The card and letter exist as drafts for the ministry while they are being prepared, and for everyone once issued.
     * A facility cannot print a cancelled certificate again.
     */
    public static function canOpenDocuments(?User $user, TpcCertificateApplication $application): bool
    {
        if (! self::canOpenFiles($user, $application)) {
            return false;
        }

        $certificate = $application->certificate;

        return $user->isRole('fasiliti')
            ? $certificate !== null && $certificate->status() !== TpcCertificate::CANCELLED
            : $certificate !== null || in_array($application->status, [TpcCertificateApplication::STATUS_GENERATION, TpcCertificateApplication::STATUS_APPROVAL], true);
    }

    /**
     * Applications of one type waiting for this user to act.
     */
    public static function pendingCount(?User $user, string $type): int
    {
        $query = self::applications(TpcCertificateApplication::query(), $user)->where('type', $type);

        return match (true) {
            $user?->isRole('unit_tpc') => $query
                ->whereIn('status', [TpcCertificateApplication::STATUS_REVIEW, TpcCertificateApplication::STATUS_GENERATION])
                ->count(),
            $user?->isRole('pendaftar') => $query->where('status', TpcCertificateApplication::STATUS_APPROVAL)->count(),
            $user?->isRole('fasiliti') => $query
                ->where(fn (Builder $waiting): Builder => $waiting
                    ->whereIn('status', [
                        TpcCertificateApplication::STATUS_PROCESSING_FEE,
                        TpcCertificateApplication::STATUS_INCOMPLETE,
                        TpcCertificateApplication::STATUS_CERTIFICATE_FEE,
                    ])
                    ->orWhereHas('certificate', fn (Builder $card): Builder => $card->whereNull('printed_at')->whereNull('cancelled_on')))
                ->count(),
            default => 0,
        };
    }

    /**
     * A facility account is matched to its facility here, never through User::regionLevel(), which reads an account
     * without a facility as nationwide.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private static function limited(Builder $query, ?User $user): Builder
    {
        if (! self::canViewModule($user)) {
            return $query->whereRaw('1 = 0');
        }

        return $user->isRole('fasiliti')
            ? $query->whereIn('facility_id', Facility::query()->quotaApplicants()->whereKey($user->facility_id)->select('facilities.id'))
            : $query;
    }
}
