<?php

namespace App\Support;

use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\NurseQualification;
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
            'qualifications.academicQualification',
            'qualifications.qualificationLevel',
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

        $qualifications = $nurse->qualifications
            ->sortBy([
                ['qualified_at', 'desc'],
                ['year', 'desc'],
                ['id', 'desc'],
            ])
            ->values();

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
            'licenseDetail' => self::licenseDetail($license),
            'alerts' => LicenseRules::alerts($nurse),
            'missing' => Completeness::missing($nurse),
            'completeness' => (int) $nurse->completeness_score,
            'statusLabel' => Labels::nurseStatus($nurse->current_status),
            'diedOn' => $nurse->died_on?->format('d/m/Y'),
            'deathNotes' => $nurse->death_notes,
            'employmentLabel' => Labels::employment($nurse->employment_status),
            'educations' => $qualifications
                ->where('kind', NurseQualification::KIND_AKADEMIK)
                ->values(),
            'professionalQualifications' => $qualifications
                ->where('kind', NurseQualification::KIND_IKHTISAS)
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

        if ($nurse->current_status !== 'aktif') {
            return 'Status semasa: '.Labels::nurseStatus($nurse->current_status);
        }

        if ($nurse->disciplinary_flag) {
            return 'Terdapat bendera tatatertib.';
        }

        $code = $nurse->requires_tpc ? 'TPC' : 'APC';

        if (! $license) {
            return "{$code} belum direkod.";
        }

        if ($license->status !== 'aktif' || ! $license->expires_at || $license->expires_at->lt(now()->startOfDay())) {
            return "{$code} telah luput.";
        }

        if ($nurse->requires_tpc && ! LicenseRules::tpcIsValid($nurse, $license)) {
            return 'TPC tidak lengkap: nombor, tarikh sah, atau preceptor.';
        }

        return 'Tidak memenuhi syarat amalan.';
    }
}
