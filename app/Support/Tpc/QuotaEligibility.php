<?php

namespace App\Support\Tpc;

use App\Models\Facility;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use Illuminate\Database\Eloquent\Builder;

/**
 * When a facility may apply for a new quota (NK), a renewal (RK) or an addition (AK).
 */
class QuotaEligibility
{
    public const NOT_ELIGIBLE = 'Fasiliti ini tidak layak memohon kuota JTWA.';

    /**
     * Why the facility cannot make this type of application today, or null when it can.
     */
    public static function blockReason(Facility $facility, string $type, ?TpcQuotaApplication $except = null): ?string
    {
        if (! $facility->is_active || $facility->quotaForm() === null) {
            return self::NOT_ELIGIBLE;
        }

        if (self::hasRunningApplication($facility, $except)) {
            return 'Satu permohonan kuota masih berjalan.';
        }

        return match ($type) {
            'NK' => self::newQuotaBlock($facility),
            'RK' => self::renewalBlock($facility),
            'AK' => self::additionBlock($facility, $except),
            default => self::NOT_ELIGIBLE,
        };
    }

    /**
     * Quotas approved before this system existed are not on record, so the facility declares them with the old letter.
     */
    public static function usesLegacyQuota(Facility $facility, string $type): bool
    {
        return $type !== 'NK' && TpcQuota::latestFor($facility->id) === null;
    }

    private static function hasRunningApplication(Facility $facility, ?TpcQuotaApplication $except): bool
    {
        return $facility->quotaApplications()
            ->where('status', '!=', TpcQuotaApplication::STATUS_DONE)
            ->when($except, fn (Builder $query): Builder => $query->whereKeyNot($except->getKey()))
            ->exists();
    }

    private static function newQuotaBlock(Facility $facility): ?string
    {
        $current = TpcQuota::currentFor($facility->id);

        return $current
            ? "Kuota semasa sah hingga {$current->expires_on->format('d/m/Y')}. Gunakan Pembaharuan atau Penambahan Kuota."
            : null;
    }

    /**
     * Renewing again before the renewed period starts would stack several three-year periods.
     */
    private static function renewalBlock(Facility $facility): ?string
    {
        $latest = TpcQuota::latestFor($facility->id);

        return $latest?->starts_on?->isAfter(today())
            ? "Kuota telah diperbaharui. Tempoh baharu bermula {$latest->starts_on->format('d/m/Y')}."
            : null;
    }

    /**
     * A quota may end while a returned addition is being corrected. It must still go through, so that the registrar can
     * reject it: a returned application cannot be deleted, and would keep the facility from renewing.
     */
    private static function additionBlock(Facility $facility, ?TpcQuotaApplication $application): ?string
    {
        if ($application?->status === TpcQuotaApplication::STATUS_INCOMPLETE) {
            return null;
        }

        if (self::usesLegacyQuota($facility, 'AK')) {
            return $application?->legacy_expires_on?->isBefore(today())
                ? 'Kuota terdahulu telah tamat. Gunakan Pembaharuan Kuota.'
                : null;
        }

        if (TpcQuota::currentFor($facility->id)) {
            return null;
        }

        $latest = TpcQuota::latestFor($facility->id);

        return "Kuota telah tamat pada {$latest->expires_on->format('d/m/Y')}. Gunakan Pembaharuan Kuota.";
    }
}
