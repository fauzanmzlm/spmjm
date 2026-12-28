<?php

namespace App\Support;

use App\Models\Nurse;
use App\Models\NurseLicense;
use Illuminate\Support\Carbon;

class LicenseRules
{
    public const THRESHOLDS = [90, 60, 30];

    /**
     * The licence in force now. One that has not started yet only counts when there is no other.
     */
    public static function currentLicense(Nurse $nurse): ?NurseLicense
    {
        $nurse->loadMissing(['licenses.licenseType']);
        $code = $nurse->requires_tpc ? 'TPC' : 'APC';

        return $nurse->licenses
            ->filter(fn (NurseLicense $license): bool => $license->licenseType?->code === $code && ! $license->isCancelled())
            ->sortByDesc(fn (NurseLicense $license): array => [$license->hasStarted(), $license->expires_at->timestamp ?? 0])
            ->first();
    }

    public static function canPractice(Nurse $nurse): bool
    {
        if (! $nurse->isActive() || $nurse->disciplinary_flag) {
            return false;
        }

        $license = self::currentLicense($nurse);

        if (! $license || $license->status !== NurseLicense::STATUS_ACTIVE || ! $license->expires_at || ! $license->hasStarted()) {
            return false;
        }

        if ($license->expires_at->lt(now()->startOfDay())) {
            return false;
        }

        if ($nurse->requires_tpc) {
            return self::tpcIsValid($nurse, $license);
        }

        return true;
    }

    public static function tpcIsValid(Nurse $nurse, NurseLicense $license): bool
    {
        $meta = $license->metadata_json ?? [];
        $preceptor = $meta['preceptor'] ?? $meta['supervisor'] ?? null;
        $placementEnd = $nurse->currentPlacement?->end_date;

        if (! filled($license->license_no) || ! filled($preceptor) || ! $license->expires_at) {
            return false;
        }

        if ($placementEnd && $license->expires_at->lt($placementEnd)) {
            return false;
        }

        return true;
    }

    public static function expiryBucket(?NurseLicense $license): ?int
    {
        if (! $license?->expires_at || $license->isReplaced()) {
            return null;
        }

        $days = (int) now()->startOfDay()->diffInDays($license->expires_at->copy()->startOfDay(), false);

        if ($days < 0) {
            return 0;
        }

        foreach (self::THRESHOLDS as $threshold) {
            if ($days <= $threshold) {
                return $threshold;
            }
        }

        return null;
    }

    public static function statusLabel(Nurse $nurse): string
    {
        $license = self::currentLicense($nurse);

        if (! $license) {
            return $nurse->requires_tpc ? 'TPC tiada' : 'APC tiada';
        }

        if ($license->expires_at?->lt(now()->startOfDay()) || $license->status !== 'aktif') {
            return ($license->licenseType?->code ?? 'Lesen').' luput';
        }

        if (! $license->hasStarted()) {
            return ($license->licenseType?->code ?? 'Lesen').' belum bermula';
        }

        $bucket = self::expiryBucket($license);

        if ($bucket) {
            return ($license->licenseType?->code ?? 'Lesen').' hampir luput';
        }

        return ($license->licenseType?->code ?? 'Lesen').' aktif';
    }

    /**
     * @return list<array{message: string, tone: 'danger'|'warning', icon: string}>
     */
    public static function alerts(Nurse $nurse): array
    {
        $alerts = [];
        $license = self::currentLicense($nurse);
        $code = $nurse->requires_tpc ? 'TPC' : 'APC';

        if (! $license) {
            $alerts[] = self::alert("{$code} belum direkod.", 'danger', 'license');
        } elseif ($license->expires_at?->lt(now()->startOfDay())) {
            $alerts[] = self::alert("{$code} telah luput.", 'danger', 'license');
        } elseif (! $license->hasStarted()) {
            $alerts[] = self::alert("{$code} belum bermula.", 'danger', 'license');
        } elseif ($bucket = self::expiryBucket($license)) {
            $alerts[] = self::alert("{$code} luput dalam {$bucket} hari.", 'warning', 'expiry');
        }

        if ($nurse->requires_tpc && $license && ! self::tpcIsValid($nurse, $license)) {
            $alerts[] = self::alert('TPC tidak lengkap: nombor, tarikh sah, atau preceptor.', 'danger', 'license');
        }

        if ($nurse->disciplinary_flag) {
            $alerts[] = self::alert('Terdapat bendera tatatertib.', 'danger', 'disciplinary');
        }

        if ($nurse->completeness_score < 100) {
            $alerts[] = self::alert('Profil belum lengkap.', 'warning', 'completeness');
        }

        return $alerts;
    }

    /**
     * @param  'danger'|'warning'  $tone
     * @return array{message: string, tone: 'danger'|'warning', icon: string}
     */
    private static function alert(string $message, string $tone, string $icon): array
    {
        return [
            'message' => $message,
            'tone' => $tone,
            'icon' => $icon,
        ];
    }

    public static function validateTpcPayload(Nurse $nurse, array $payload): array
    {
        $errors = [];
        $expires = isset($payload['expires_at']) ? Carbon::parse($payload['expires_at']) : null;
        $meta = $payload['metadata_json'] ?? [];
        $placementEnd = $nurse->currentPlacement?->end_date;

        if (! filled($payload['license_no'] ?? null)) {
            $errors[] = 'Nombor TPC wajib.';
        }

        if (! $expires) {
            $errors[] = 'Tarikh luput TPC wajib.';
        }

        if (! filled($meta['preceptor'] ?? $meta['supervisor'] ?? null)) {
            $errors[] = 'Preceptor atau penyelia TPC wajib.';
        }

        if ($expires && $placementEnd && $expires->lt($placementEnd)) {
            $errors[] = 'Tempoh TPC mesti meliputi tarikh tamat penempatan.';
        }

        return $errors;
    }
}
