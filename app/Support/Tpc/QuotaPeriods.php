<?php

namespace App\Support\Tpc;

use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use Illuminate\Support\Carbon;

/**
 * What a decided application does to the facility's quota. Periods run three years and are counted from the decision,
 * not from the day the letter is sent.
 */
class QuotaPeriods
{
    private const YEARS = 3;

    /**
     * The quota the letter will state, without saving anything. Null when the application was not approved.
     */
    public static function preview(TpcQuotaApplication $application): ?TpcQuota
    {
        if (! $application->isApproved()) {
            return null;
        }

        $quota = $application->type === 'AK'
            ? (self::quotaBeingRaised($application) ?? self::legacyQuota($application))->replicate()
            : self::newPeriod($application);

        if ($application->type === 'AK') {
            $quota->count += (int) $application->approved_count;
        }

        return $quota;
    }

    /**
     * Record the approved quota: a new period for NK and RK, a higher count on the existing one for AK.
     */
    public static function grant(TpcQuotaApplication $application): ?TpcQuota
    {
        if (! $application->isApproved()) {
            return null;
        }

        if ($application->type === 'AK') {
            return self::raise($application);
        }

        $period = self::newPeriod($application);

        if ($application->type === 'RK' && TpcQuota::latestFor($application->facility_id) === null) {
            self::legacyQuota($application)->save();
        }

        $period->save();

        return $period;
    }

    /**
     * Date the quota of an addition ended when it is over, so it can no longer be raised.
     */
    public static function expiredBeforeAddition(TpcQuotaApplication $application): ?Carbon
    {
        if ($application->type !== 'AK' || TpcQuota::currentFor($application->facility_id)) {
            return null;
        }

        $expiresOn = TpcQuota::latestFor($application->facility_id)?->expires_on ?? $application->legacy_expires_on;

        return $expiresOn?->isBefore(today()) ? $expiresOn : null;
    }

    /**
     * An addition also applies to a renewed period that was approved but has not started.
     */
    private static function raise(TpcQuotaApplication $application): TpcQuota
    {
        $quota = self::quotaBeingRaised($application) ?? self::legacyQuota($application);
        $quota->count += (int) $application->approved_count;
        $quota->save();

        TpcQuota::query()
            ->where('facility_id', $application->facility_id)
            ->whereKeyNot($quota->id)
            ->whereDate('starts_on', '>', $application->decided_at->toDateString())
            ->increment('count', (int) $application->approved_count);

        return $quota;
    }

    private static function quotaBeingRaised(TpcQuotaApplication $application): ?TpcQuota
    {
        return TpcQuota::currentFor($application->facility_id, $application->decided_at);
    }

    /**
     * A renewal follows straight on from the previous period unless that one had already ended when it was decided.
     */
    private static function newPeriod(TpcQuotaApplication $application): TpcQuota
    {
        $startsOn = $application->decided_at->copy()->startOfDay();

        if ($application->type === 'RK') {
            $previousEnd = TpcQuota::latestFor($application->facility_id)?->expires_on ?? $application->legacy_expires_on;

            if ($previousEnd?->greaterThanOrEqualTo($startsOn)) {
                $startsOn = $previousEnd->copy()->addDay();
            }
        }

        return new TpcQuota([
            'facility_id' => $application->facility_id,
            'tpc_quota_application_id' => $application->id,
            'letter_no' => $application->reference_no,
            'count' => (int) $application->approved_count,
            'starts_on' => $startsOn,
            'expires_on' => $startsOn->copy()->addYears(self::YEARS)->subDay(),
        ]);
    }

    /**
     * The quota approved before this system existed, as declared by the facility and checked by the TPC unit.
     */
    private static function legacyQuota(TpcQuotaApplication $application): TpcQuota
    {
        return new TpcQuota([
            'facility_id' => $application->facility_id,
            'tpc_quota_application_id' => $application->id,
            'letter_no' => (string) $application->legacy_letter_no,
            'count' => (int) $application->legacy_count,
            'expires_on' => $application->legacy_expires_on,
            'is_legacy' => true,
        ]);
    }
}
