<?php

namespace App\Support\Tpc;

use App\Models\NurseLicense;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;

/**
 * The TPC number: T and at least four digits. It belongs to the nurse for good and is never given out twice.
 */
class TpcNumber
{
    /**
     * Call this while holding the "tpc-no" lock, taken before the transaction starts. Otherwise two approvals at the
     * same moment read the same highest number.
     */
    public static function next(): string
    {
        $highest = (int) TpcNurse::query()->selectRaw('MAX(CAST(SUBSTR(tpc_no, 2) AS UNSIGNED)) AS highest')->value('highest');
        $next = max($highest + 1, (int) config('spmjm.tpc.first_number'));

        while (self::isTaken(self::format($next))) {
            $next++;
        }

        return self::format($next);
    }

    private static function format(int $number): string
    {
        return 'T'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Older certificates reach the system through a renewal or a nurse's licence record, not through this sequence.
     */
    private static function isTaken(string $number): bool
    {
        return TpcNurse::query()->where('tpc_no', $number)->exists()
            || TpcCertificateApplication::query()->where('legacy_tpc_no', $number)->exists()
            || NurseLicense::query()->where('license_no', $number)->exists();
    }
}
