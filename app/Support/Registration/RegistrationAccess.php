<?php

namespace App\Support\Registration;

use App\Models\RegistrationApplication;
use App\Models\User;
use App\Support\AccessScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who may see and act on which registration applications. Any account linked to a nurse record is that nurse's own
 * applicant, whatever its role, and nobody handles their own application.
 */
class RegistrationAccess
{
    /**
     * Matrons and HR confirm the APC of their own nurses. A RON may name an illness, so they never see one.
     *
     * @var list<string>
     */
    private const EMPLOYER_ROLES = ['matron', 'hr'];

    /**
     * Whether the user can see applications of this kind, or of any kind.
     */
    public static function canViewModule(?User $user, ?string $kind = null): bool
    {
        if (! $user?->is_active) {
            return false;
        }

        return $user->nurse_id !== null
            || self::isBoard($user)
            || self::isObserver($user)
            || ($user->isRole(...self::EMPLOYER_ROLES) && $kind !== 'NR');
    }

    /**
     * Limit a query to the applications the user may see. Drafts are for the applicant alone.
     *
     * @param  Builder<RegistrationApplication>  $query
     * @return Builder<RegistrationApplication>
     */
    public static function applications(Builder $query, ?User $user): Builder
    {
        if (! self::canViewModule($user)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(fn (Builder $visible): Builder => $visible
            ->where('nurse_id', $user->nurse_id ?? 0)
            ->orWhere(fn (Builder $handled): Builder => self::handled($handled, $user)));
    }

    public static function canView(?User $user, RegistrationApplication $application): bool
    {
        return self::applications(RegistrationApplication::query(), $user)->whereKey($application->getKey())->exists();
    }

    /**
     * Attachments show the full IC number and private letters, which observers may not open.
     */
    public static function canOpenFiles(?User $user, RegistrationApplication $application): bool
    {
        return self::canView($user, $application)
            && (self::isApplicant($user, $application) || ! self::isObserver($user));
    }

    /**
     * The issued document. The registrar previews it before approving, and a nurse may no longer print a cancelled one.
     */
    public static function canOpenDocument(?User $user, RegistrationApplication $application): bool
    {
        if ($application->license === null) {
            return self::canDecide($user, $application);
        }

        return self::canOpenFiles($user, $application)
            && ! ($application->license->isCancelled() && self::isApplicant($user, $application));
    }

    /**
     * Why a nurse asks for a RON may be an illness.
     */
    public static function canSeeReason(?User $user, RegistrationApplication $application): bool
    {
        return self::canOpenFiles($user, $application);
    }

    public static function isApplicant(?User $user, RegistrationApplication $application): bool
    {
        return $user?->nurse_id !== null && (int) $user->nurse_id === (int) $application->nurse_id;
    }

    /**
     * The nurse's employer reviews an APC and the APC unit reviews a RON.
     */
    public static function canReview(?User $user, RegistrationApplication $application): bool
    {
        return $application->status === RegistrationApplication::STATUS_REVIEW
            && self::isReviewer($user, $application->kind)
            && ! self::isApplicant($user, $application)
            && self::canView($user, $application);
    }

    public static function canDecide(?User $user, RegistrationApplication $application): bool
    {
        return $application->status === RegistrationApplication::STATUS_APPROVAL
            && $user?->isRole('pendaftar')
            && ! self::isApplicant($user, $application)
            && self::canView($user, $application);
    }

    /**
     * Applications of one kind waiting for this user to act, as the applicant or as staff.
     */
    public static function pendingCount(?User $user, string $kind): int
    {
        if (! self::canViewModule($user, $kind)) {
            return 0;
        }

        $statuses = array_keys(array_filter([
            RegistrationApplication::STATUS_REVIEW => self::isReviewer($user, $kind),
            RegistrationApplication::STATUS_APPROVAL => $user->isRole('pendaftar'),
        ]));

        return self::applications(RegistrationApplication::query(), $user)
            ->where('kind', $kind)
            ->where(fn (Builder $waiting): Builder => $waiting
                ->where(fn (Builder $own): Builder => $own
                    ->where('nurse_id', $user->nurse_id ?? 0)
                    ->whereIn('status', [RegistrationApplication::STATUS_INCOMPLETE, RegistrationApplication::STATUS_PAYMENT]))
                ->orWhere(fn (Builder $others): Builder => $others
                    ->where('nurse_id', '!=', $user->nurse_id ?? 0)
                    ->whereIn('status', $statuses)))
            ->count();
    }

    /**
     * What the user sees because of their role rather than as the applicant.
     *
     * @param  Builder<RegistrationApplication>  $query
     * @return Builder<RegistrationApplication>
     */
    private static function handled(Builder $query, User $user): Builder
    {
        $query->where('status', '!=', RegistrationApplication::STATUS_DRAFT);

        return match (true) {
            self::isBoard($user), self::isObserver($user) => $query,
            $user->isRole(...self::EMPLOYER_ROLES) => $query
                ->where('kind', 'NA')
                ->whereHas('nurse', fn (Builder $nurses): Builder => AccessScope::nurses($nurses, $user)),
            default => $query->whereRaw('1 = 0'),
        };
    }

    private static function isReviewer(?User $user, string $kind): bool
    {
        return match ($kind) {
            'NA' => $user?->isRole(...self::EMPLOYER_ROLES) ?? false,
            'NR' => $user?->isRole('unit_apc') ?? false,
            default => false,
        };
    }

    private static function isBoard(User $user): bool
    {
        return $user->isRole('unit_apc', 'pendaftar');
    }

    private static function isObserver(User $user): bool
    {
        return $user->isRole('admin', 'auditor') && $user->regionLevel() === 'kebangsaan';
    }
}
