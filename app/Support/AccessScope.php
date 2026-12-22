<?php

namespace App\Support;

use App\Models\Facility;
use App\Models\Nurse;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AccessScope
{
    public static function nurses(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        return match ($user->role) {
            'nurse' => $query->whereKey($user->nurse_id ?: 0),
            'matron' => $query->where('ward_id', $user->ward_id ?: 0),
            'hr', 'auditor', 'admin' => self::withinRegion($query, $user),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Limit a nurse query to the user's region: their facility (with sub-facilities), their state, or everything for KKM.
     */
    public static function withinRegion(Builder $nurseQuery, User $user): Builder
    {
        return match ($user->regionLevel()) {
            'fasiliti' => $nurseQuery->whereIn('facility_id', Facility::selfAndDescendantIds((int) $user->facility_id)),
            'negeri' => $nurseQuery->whereIn('facility_id', Facility::query()->select('id')->where('state_id', $user->state_id)),
            default => $nurseQuery,
        };
    }

    public static function isWithinRegion(User $user, Nurse $nurse): bool
    {
        return match ($user->regionLevel()) {
            'fasiliti' => in_array((int) $nurse->facility_id, Facility::selfAndDescendantIds((int) $user->facility_id), true),
            'negeri' => $nurse->facility_id !== null
                && Facility::query()->whereKey($nurse->facility_id)->where('state_id', $user->state_id)->exists(),
            default => true,
        };
    }

    public static function canViewNurse(?User $user, Nurse $nurse): bool
    {
        if (! $user) {
            return false;
        }

        return match ($user->role) {
            'nurse' => (int) $user->nurse_id === (int) $nurse->id,
            'matron' => (int) $user->ward_id === (int) $nurse->ward_id,
            'hr', 'auditor', 'admin' => self::isWithinRegion($user, $nurse),
            default => false,
        };
    }

    public static function canSearchDirectory(?User $user): bool
    {
        return $user?->isRole('matron', 'hr', 'auditor', 'admin') ?? false;
    }

    public static function canManageRecords(?User $user): bool
    {
        return $user?->isRole('hr', 'admin') ?? false;
    }

    public static function canViewDeathRecords(?User $user): bool
    {
        return $user?->isRole('hr', 'auditor', 'admin') ?? false;
    }

    public static function canViewSickLeaveRecords(?User $user): bool
    {
        return $user?->isRole('hr', 'auditor', 'admin') ?? false;
    }

    /**
     * Separations, grade history and the AHK 1 / Gain & Lost returns: JKN and KKM staff, not ward matrons.
     */
    public static function canViewWorkforceMovements(?User $user): bool
    {
        return $user?->isRole('hr', 'auditor', 'admin') ?? false;
    }

    public static function canManageDeathRecords(?User $user): bool
    {
        return self::canManageRecords($user);
    }

    public static function canApprove(?User $user): bool
    {
        return $user?->isRole('matron', 'hr', 'admin') ?? false;
    }

    public static function canExport(?User $user): bool
    {
        return $user?->isRole('hr', 'auditor', 'admin') ?? false;
    }

    public static function canViewAudit(?User $user): bool
    {
        return $user?->isRole('auditor', 'admin') ?? false;
    }

    public static function canManageSettings(?User $user): bool
    {
        return $user?->isRole('hr', 'admin') ?? false;
    }

    public static function canSeeSensitive(?User $user, ?Nurse $nurse = null): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isRole('hr', 'admin', 'matron')) {
            return $nurse ? self::canViewNurse($user, $nurse) : true;
        }

        return $user->isRole('nurse') && $nurse && (int) $user->nurse_id === (int) $nurse->id;
    }

    public static function maskIc(?string $ic, ?User $user, ?Nurse $nurse = null): string
    {
        if (! filled($ic)) {
            return '-';
        }

        if (self::canSeeSensitive($user, $nurse)) {
            return $ic;
        }

        $digits = preg_replace('/\D+/', '', $ic) ?: $ic;

        return str_repeat('*', max(strlen($digits) - 4, 0)).substr($digits, -4);
    }

    public static function maskAddress(?string $address, ?User $user, ?Nurse $nurse = null): string
    {
        if (! filled($address)) {
            return '-';
        }

        return self::canSeeSensitive($user, $nurse) ? $address : 'Dilindungi';
    }
}
