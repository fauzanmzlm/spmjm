<?php

namespace App\Support;

use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\User;
use Illuminate\Support\Str;

class NurseProfile
{
    /**
     * @return array<string, mixed>
     */
    public static function present(Nurse $nurse, ?User $user): array
    {
        $nurse->loadMissing([
            'grade',
            'ward',
            'facility',
            'licenses.licenseType',
            'licenses.apcType',
            'placements.ward',
            'placements.facility',
            'documents.documentType',
            'currentPlacement',
            'academicQualifications.academicQualification',
            'professionalQualifications.qualificationLevel',
            'workExperiences.workField',
            'workExperiences.jobTitle',
            'employers',
            'sickLeaves',
            'trainingTranscripts',
            'nationalityCountry',
            'maritalStatus',
            'addressCountry',
            'mailingState',
            'race',
            'religion',
            'trainingInstitution',
            'sponsorship',
        ]);

        $qualificationSort = [
            ['qualified_at', 'desc'],
            ['year', 'desc'],
            ['id', 'desc'],
        ];

        $license = LicenseRules::currentLicense($nurse);
        $canSeeSensitive = AccessScope::canSeeSensitive($user, $nurse);

        return [
            'nurse' => $nurse,
            'initials' => self::initials($nurse->name),
            'photoUrl' => NurseAvatar::url($nurse),
            'canSeeSensitive' => $canSeeSensitive,
            'icNo' => AccessScope::maskIc($nurse->ic_no, $user, $nurse),
            'passportNo' => AccessScope::maskIc($nurse->passport_no, $user, $nurse),
            'address' => AccessScope::maskAddress($nurse->address, $user, $nurse),
            'mailingAddress' => AccessScope::maskAddress($nurse->mailing_address, $user, $nurse),
            'practiceLabel' => $nurse->practiceLabel(),
            'practiceReason' => self::practiceReason($nurse, $license),
            'canPractice' => $nurse->canPractice(),
            'licenseLabel' => LicenseRules::statusLabel($nurse),
            'licenseDetail' => self::licenseDetail(LicenseRules::currentRetention($nurse) ?? $license),
            'alerts' => LicenseRules::alerts($nurse),
            'missing' => Completeness::missing($nurse),
            'completeness' => (int) $nurse->completeness_score,
            'statusLabel' => Labels::nurseStatus($nurse->current_status),
            'diedOn' => $nurse->died_on?->format('d/m/Y'),
            'deathNotes' => $nurse->death_notes,
            'employmentLabel' => Labels::employment($nurse->employment_status),
            'educations' => $nurse->academicQualifications
                ->sortBy($qualificationSort)
                ->values(),
            'professionalQualifications' => $nurse->professionalQualifications
                ->sortBy($qualificationSort)
                ->values(),
            'workExperiences' => $nurse->workExperiences,
            'employers' => $nurse->employers,
            'sickLeaves' => $nurse->sickLeaves,
            'transcript' => TrainingTranscript::present($nurse),
            'apcRecords' => $nurse->licenses
                ->filter(fn (NurseLicense $license): bool => $license->licenseType?->code === 'APC')
                ->sortBy([
                    ['year', 'desc'],
                    ['issued_at', 'desc'],
                    ['id', 'desc'],
                ])
                ->values(),
            'canManageQualifications' => AccessScope::canManageRecords($user),
        ];
    }

    public static function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];

        return Str::of(collect($parts)->filter()->take(2)->map(
            fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1))
        )->implode(''))->toString() ?: 'JM';
    }

    private static function licenseDetail(?NurseLicense $license): string
    {
        if (! $license) {
            return 'Tiada';
        }

        $expires = $license->expires_at?->format('d/m/Y');

        return trim(($license->licenseType?->code ?? '').' '.$license->license_no.($expires ? ' · '.$expires : ''));
    }

    private static function practiceReason(Nurse $nurse, ?NurseLicense $license): string
    {
        if ($nurse->canPractice()) {
            $expires = $license->expires_at?->format('d/m/Y');
            $label = LicenseRules::statusLabel($nurse);

            return $expires ? $label.' · '.$expires : $label;
        }

        if (! $nurse->isActive()) {
            return 'Status semasa: '.$nurse->statusLabel();
        }

        if ($nurse->disciplinary_flag) {
            return 'Terdapat bendera tatatertib.';
        }

        if ($retention = LicenseRules::currentRetention($nurse)) {
            return "Memegang RON hingga {$retention->expires_at?->format('d/m/Y')}.";
        }

        $code = $nurse->requires_tpc ? 'TPC' : 'APC';

        if (! $license) {
            return "{$code} belum direkod.";
        }

        if ($license->status !== 'aktif' || ! $license->expires_at || $license->expires_at->lt(now()->startOfDay())) {
            return "{$code} telah luput.";
        }

        if (! $license->hasStarted()) {
            return "{$code} bermula pada {$license->starts_at->format('d/m/Y')}.";
        }

        if ($nurse->requires_tpc && ! LicenseRules::tpcIsValid($nurse, $license)) {
            return 'TPC tidak lengkap: nombor, tarikh sah, atau preceptor.';
        }

        return 'Tidak memenuhi syarat amalan.';
    }
}
