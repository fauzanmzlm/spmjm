<?php

namespace App\Support\Tpc;

use App\Models\Facility;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who may see which quota applications. Facilities see their own; the ministry sees everything except drafts.
 */
class QuotaAccess
{
    public static function canViewModule(?User $user): bool
    {
        return ($user?->is_active ?? false) && ($user->isTpcRole() || self::isObserver($user));
    }

    /**
     * Limit a query to the applications the user may see.
     *
     * A facility account is matched to its facility here, never through User::regionLevel(), which reads an account
     * without a facility as nationwide.
     *
     * @param  Builder<TpcQuotaApplication>  $query
     * @return Builder<TpcQuotaApplication>
     */
    public static function applications(Builder $query, ?User $user): Builder
    {
        if ($user === null || ! self::canViewModule($user)) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isRole('fasiliti')) {
            return $query->whereIn(
                'facility_id',
                Facility::query()->quotaApplicants()->whereKey($user->facility_id)->select('facilities.id'),
            );
        }

        return $query->where('status', '!=', TpcQuotaApplication::STATUS_DRAFT);
    }

    public static function canView(?User $user, TpcQuotaApplication $application): bool
    {
        return self::applications(TpcQuotaApplication::query(), $user)->whereKey($application->getKey())->exists();
    }

    public static function canViewQuota(?User $user, TpcQuota $quota): bool
    {
        return self::canViewModule($user) && (! $user->isRole('fasiliti') || $quota->facility_id === $user->facility_id);
    }

    /**
     * Facilities learn the decision only once the letter has been sent to them.
     */
    public static function canSeeDecision(?User $user, TpcQuotaApplication $application): bool
    {
        return filled($application->decision)
            && self::canView($user, $application)
            && (! $user->isRole('fasiliti') || $application->status === TpcQuotaApplication::STATUS_DONE);
    }

    /**
     * Applications of one type waiting for this user to act.
     */
    public static function pendingCount(?User $user, string $type): int
    {
        $query = self::applications(TpcQuotaApplication::query(), $user)->where('type', $type);

        return match (true) {
            $user?->isRole('unit_tpc') => $query
                ->whereIn('status', [TpcQuotaApplication::STATUS_REVIEW, TpcQuotaApplication::STATUS_DECIDED])
                ->count(),
            $user?->isRole('pendaftar') => $query->where('status', TpcQuotaApplication::STATUS_APPROVAL)->count(),
            $user?->isRole('fasiliti') => $query
                ->where(fn (Builder $waiting): Builder => $waiting
                    ->where('status', TpcQuotaApplication::STATUS_INCOMPLETE)
                    ->orWhere(fn (Builder $letter): Builder => $letter
                        ->where('status', TpcQuotaApplication::STATUS_DONE)
                        ->whereNull('received_at')))
                ->count(),
            default => 0,
        };
    }

    /**
     * Admins and KKM auditors follow every application but take no part in deciding it.
     */
    private static function isObserver(User $user): bool
    {
        return $user->isRole('admin') || ($user->isRole('auditor') && $user->regionLevel() === 'kebangsaan');
    }
}
