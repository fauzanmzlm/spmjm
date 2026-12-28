<?php

namespace App\Support;

use App\Models\DeathCandidate;
use App\Models\Nurse;
use App\Models\NurseCredential;
use App\Models\NurseLicense;
use App\Models\User;
use App\Support\Registration\RegistrationAccess;
use App\Support\Tpc\CertificateAccess;
use App\Support\Tpc\QuotaAccess;
use Illuminate\Database\Eloquent\Builder;

class NavigationBadges
{
    public static function incompleteNurses(?User $user = null): ?string
    {
        $count = AccessScope::nurses(Nurse::query(), $user ?? auth()->user())
            ->where('completeness_score', '<', 100)
            ->count();

        return self::badge($count);
    }

    public static function pendingDeathCandidates(?User $user = null): ?string
    {
        $user ??= auth()->user();
        $query = DeathCandidate::query()->pending();

        if ($user?->regionLevel() !== 'kebangsaan') {
            $query->whereHas('nurse', fn (Builder $nurse): Builder => AccessScope::nurses($nurse, $user));
        }

        return self::badge($query->count());
    }

    public static function licensesNeedingAttention(?User $user = null): ?string
    {
        $count = self::scopedToNurse(NurseLicense::query(), $user ?? auth()->user())
            ->where('status', '!=', NurseLicense::STATUS_CANCELLED)
            ->notReplaced()
            ->where(function (Builder $query): void {
                $query->where('status', 'luput')
                    ->orWhereDate('expires_at', '<=', now()->addDays(90));
            })
            ->count();

        return self::badge($count);
    }

    public static function credentialsDueForReview(?User $user = null): ?string
    {
        $count = self::scopedToNurse(NurseCredential::query(), $user ?? auth()->user())
            ->where('status', 'aktif')
            ->whereNotNull('reassessment_date')
            ->whereDate('reassessment_date', '<=', now()->addDays(90))
            ->count();

        return self::badge($count);
    }

    public static function pendingQuotaApplications(string $type, ?User $user = null): ?string
    {
        return self::badge(QuotaAccess::pendingCount($user ?? auth()->user(), $type));
    }

    public static function pendingCertificateApplications(string $type, ?User $user = null): ?string
    {
        return self::badge(CertificateAccess::pendingCount($user ?? auth()->user(), $type));
    }

    public static function pendingRegistrationApplications(string $kind, ?User $user = null): ?string
    {
        return self::badge(RegistrationAccess::pendingCount($user ?? auth()->user(), $kind));
    }

    private static function scopedToNurse(Builder $query, ?User $user): Builder
    {
        return $query->whereHas('nurse', fn (Builder $nurse): Builder => AccessScope::nurses($nurse, $user));
    }

    private static function badge(int $count): ?string
    {
        return $count > 0 ? (string) $count : null;
    }
}
