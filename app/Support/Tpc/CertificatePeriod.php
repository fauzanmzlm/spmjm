<?php

namespace App\Support\Tpc;

use App\Models\TpcCertificateApplication;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The twelve months a certificate is valid for, counted from the registrar's approval. A renewal approved before the
 * previous certificate ends follows straight on from it. An elective certificate covers the placement, from the approval on.
 */
class CertificatePeriod
{
    /**
     * @return array{0: Carbon, 1: Carbon} first and last day
     */
    public static function for(TpcCertificateApplication $application, CarbonInterface $approvedOn): array
    {
        $startsOn = Carbon::parse($approvedOn)->startOfDay();

        if ($application->isElective()) {
            return [
                $startsOn->max(Carbon::parse($application->form_data['penempatan_mula'])),
                Carbon::parse($application->form_data['penempatan_tamat']),
            ];
        }

        $previousEnd = self::previousEnd($application);

        if ($previousEnd?->greaterThanOrEqualTo($startsOn)) {
            $startsOn = Carbon::parse($previousEnd)->addDay();
        }

        return [$startsOn, $startsOn->copy()->addYearNoOverflow()->subDay()];
    }

    private static function previousEnd(TpcCertificateApplication $application): ?CarbonInterface
    {
        if ($application->type !== 'RT') {
            return null;
        }

        return $application->usesLegacyCertificate()
            ? $application->legacy_expires_on
            : $application->nurse->certificates()
                ->forEmployment()
                ->where('facility_id', $application->facility_id)
                ->whereNull('cancelled_on')
                ->where(fn ($earlier) => $earlier
                    ->whereNull('tpc_certificate_application_id')
                    ->orWhere('tpc_certificate_application_id', '!=', $application->id))
                ->orderByDesc('expires_on')
                ->first()?->expires_on;
    }
}
