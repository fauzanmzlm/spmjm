<?php

namespace App\Support;

use App\Filament\Resources\Nurses\NurseResource;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\NurseProfessionalQualification;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Storage;

/**
 * Digital staff card. It is meant to be shown to other people, so it leaves out the identity number,
 * contact details and the reason a nurse may not practise.
 */
class NurseCard
{
    /**
     * @return array{
     *     name: string,
     *     initials: string,
     *     photoUrl: string|null,
     *     position: string,
     *     facility: string,
     *     ward: string,
     *     staffNo: string,
     *     ljmNo: string,
     *     isActive: bool,
     *     statusLabel: string,
     *     statusDetail: string,
     *     statusTone: 'success'|'warning'|'danger'|'muted',
     *     credentials: array<string, string>,
     *     qrCode: string,
     *     generatedAt: string
     * }
     */
    public static function present(Nurse $nurse): array
    {
        $nurse->loadMissing(['grade', 'ward', 'facility', 'licenses.licenseType', 'licenses.apcType', 'professionalQualifications.qualificationLevel']);
        $license = LicenseRules::currentRetention($nurse) ?? LicenseRules::currentLicense($nurse);

        return [
            'name' => (string) $nurse->name,
            'initials' => NurseProfile::initials($nurse->name),
            'photoUrl' => self::photoUrl($nurse),
            'position' => self::text($nurse->grade?->name ?: $nurse->category),
            'facility' => self::text($nurse->facility?->name),
            'ward' => self::text($nurse->ward?->name),
            'staffNo' => self::text($nurse->staff_no),
            'ljmNo' => self::text($nurse->ljm_no),
            'isActive' => $nurse->isActive(),
            'statusLabel' => Labels::titleCase($nurse->isActive() ? $nurse->practiceLabel() : 'Tidak aktif'),
            'statusDetail' => self::statusDetail($nurse, $license),
            'statusTone' => self::statusTone($nurse, $license),
            'credentials' => [
                'Jenis lesen' => self::licenseType($license),
                'No. lesen' => self::text($license?->license_no),
                'Sah hingga' => self::text($license?->expires_at?->format('d/m/Y')),
                'Tarikh daftar' => self::text($nurse->registration_date?->format('d/m/Y')),
                'Kelayakan ikhtisas' => self::latestQualification($nurse),
            ],
            'qrCode' => self::qrCode(NurseResource::getUrl('view', ['record' => $nurse])),
            'generatedAt' => now()->format('d/m/Y, H:i'),
        ];
    }

    /**
     * Only licence facts are named. Discipline and employment reasons stay on the profile page.
     */
    private static function statusDetail(Nurse $nurse, ?NurseLicense $license): string
    {
        $code = $nurse->requires_tpc ? 'TPC' : 'APC';

        return match (true) {
            ! $nurse->isActive() => 'Rujuk profil dalam SPMJM',
            $license?->licenseType?->code === 'RON' => "Memegang RON hingga {$license->expires_at?->format('d/m/Y')}",
            ! $license => "{$code} belum direkod",
            (bool) $license->expires_at?->lt(now()->startOfDay()) => "{$code} luput pada {$license->expires_at->format('d/m/Y')}",
            $license->status !== 'aktif' => $code.' '.mb_strtolower(Labels::licenseStatus($license->status)),
            ! $license->hasStarted() => "{$code} bermula pada {$license->starts_at->format('d/m/Y')}",
            $nurse->canPractice() && LicenseRules::expiryBucket($license) !== null => "{$code} hampir luput: {$license->expires_at->format('d/m/Y')}",
            $nurse->canPractice() => "{$code} sah hingga {$license->expires_at->format('d/m/Y')}",
            default => 'Rujuk profil dalam SPMJM',
        };
    }

    /**
     * @return 'success'|'warning'|'danger'|'muted'
     */
    private static function statusTone(Nurse $nurse, ?NurseLicense $license): string
    {
        return match (true) {
            ! $nurse->isActive() => 'muted',
            ! $nurse->canPractice() => 'danger',
            LicenseRules::expiryBucket($license) !== null => 'warning',
            default => 'success',
        };
    }

    private static function licenseType(?NurseLicense $license): string
    {
        return implode(' · ', array_filter([$license?->licenseType?->code, $license?->apcType?->name])) ?: '-';
    }

    private static function latestQualification(Nurse $nurse): string
    {
        /** @var NurseProfessionalQualification|null $qualification */
        $qualification = $nurse->professionalQualifications
            ->sortBy([['qualified_at', 'desc'], ['year', 'desc'], ['id', 'desc']])
            ->first();

        return self::text($qualification?->field ?: $qualification?->qualificationName());
    }

    /**
     * Returns null when there is no usable photo, so the card can draw the initials instead.
     */
    private static function photoUrl(Nurse $nurse): ?string
    {
        $disk = Storage::disk('public');

        return filled($nurse->photo_path) && $disk->exists($nurse->photo_path)
            ? $disk->url($nurse->photo_path)
            : null;
    }

    private static function qrCode(string $url): string
    {
        return (new QRCode(new QROptions([
            'eccLevel' => EccLevel::M,
            'addQuietzone' => false,
            'connectPaths' => true,
            'drawLightModules' => false,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'svgUseFillAttributes' => false,
        ])))->render($url);
    }

    private static function text(?string $value): string
    {
        return filled($value) ? $value : '-';
    }
}
