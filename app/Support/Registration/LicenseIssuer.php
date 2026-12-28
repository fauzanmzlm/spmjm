<?php

namespace App\Support\Registration;

use App\Models\LicenseType;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\Workflow\StoredPdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns an approved application into a licence on the nurse's record, with its frozen document. A nurse is either
 * practising or retained on the register, so the licences it takes over from are cancelled with it.
 */
class LicenseIssuer
{
    /**
     * Runs inside the approval, so either all of it is stored or nothing.
     *
     * @return array{0: NurseLicense, 1: Collection<int, NurseLicense>} the new licence and the ones it replaced
     */
    public static function issue(RegistrationApplication $application, User $registrar): array
    {
        $kind = ApplicationKind::for($application->kind);
        [$startsOn, $expiresOn] = $kind->period($application, now());
        $number = LicenseNumber::next($kind->licenseCode(), $application->year);
        $replaced = self::cancelReplaced($application, $number);

        $license = $application->license()->create([
            'nurse_id' => $application->nurse_id,
            'license_type_id' => LicenseType::query()->where('code', $kind->licenseCode())->sole()->id,
            'license_no' => $number,
            'issued_at' => today(),
            'starts_at' => $startsOn,
            'expires_at' => $expiresOn,
            'year' => $application->year,
            'status' => NurseLicense::STATUS_ACTIVE,
            'registrar_name' => $registrar->name,
            'verification_token' => Str::random(32),
            ...$kind->licenseDetails($application),
        ]);

        $license->update(['document_path' => StoredPdf::put(
            "{$application->storageDirectory()}/dokumen.pdf",
            $kind->render($application, $license),
            'Dokumen tidak dapat disimpan, jadi permohonan belum diluluskan. Cuba lagi atau hubungi pentadbir sistem.',
        )]);
        AuditLogger::log('create', $license, meta: ['permohonan' => $application->reference_no]);

        $application->nurse->unsetRelation('licenses')->refreshCompleteness();

        return [$license, $replaced];
    }

    /**
     * Licences in force that an approval of this application would cancel.
     *
     * @return Collection<int, NurseLicense>
     */
    public static function replacedBy(RegistrationApplication $application): Collection
    {
        $kind = ApplicationKind::for($application->kind);

        return $application->nurse->licenses()
            ->with('licenseType')
            ->where('status', NurseLicense::STATUS_ACTIVE)
            ->get()
            ->filter(fn (NurseLicense $license): bool => $kind->replaces($application, $license) && self::isInForce($license));
    }

    /**
     * @return Collection<int, NurseLicense>
     */
    private static function cancelReplaced(RegistrationApplication $application, string $number): Collection
    {
        $replaced = self::replacedBy($application);

        foreach ($replaced as $license) {
            $license->update([
                'status' => NurseLicense::STATUS_CANCELLED,
                'cancelled_on' => today(),
                'cancelled_reason' => "Digantikan oleh {$number}",
            ]);
            AuditLogger::log('update', $license, meta: ['dibatalkan' => $number]);
        }

        return $replaced;
    }

    /**
     * Licences without an end date never run out by themselves.
     */
    private static function isInForce(NurseLicense $license): bool
    {
        return ! $license->expires_at instanceof CarbonInterface || $license->expires_at->gte(today());
    }
}
