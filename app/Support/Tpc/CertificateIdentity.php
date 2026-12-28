<?php

namespace App\Support\Tpc;

use App\Models\TpcCertificateApplication;
use Carbon\Carbon;

/**
 * Who an application is for. The home board and the examination confirm one person, so the TPC unit has to look again
 * when a corrected form names somebody else.
 */
class CertificateIdentity
{
    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'nama' => 'Nama',
        'pasport' => 'No. pasport',
        'warganegara' => 'Warganegara',
        'tarikh_lahir' => 'Tarikh lahir',
    ];

    /**
     * @return array{nama: string|null, pasport: string|null, warganegara: string|null, tarikh_lahir: string|null}
     */
    public static function of(TpcCertificateApplication $application): array
    {
        return [
            'nama' => $application->nurse_name,
            'pasport' => $application->passport_no,
            'warganegara' => $application->nationality,
            'tarikh_lahir' => $application->form_data['tarikh_lahir'] ?? null,
        ];
    }

    /**
     * What is different from the person whose checks were recorded, as old and new values. Empty without any checks.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function changesSinceReview(TpcCertificateApplication $application): array
    {
        $reviewed = $application->review_data['identity'] ?? null;

        if (! $application->needsReview() || $reviewed === null) {
            return [];
        }

        $changes = [];

        foreach (self::of($application) as $field => $value) {
            $before = (string) ($reviewed[$field] ?? '');

            if (mb_strtolower($before) !== mb_strtolower((string) $value)) {
                $changes[$field] = [$before, (string) $value];
            }
        }

        return $changes;
    }

    /**
     * @return list<string>
     */
    public static function warnings(TpcCertificateApplication $application, bool $showsPassport): array
    {
        $changes = array_map(
            fn (string $field, array $values): string => self::describe($field, $values, $showsPassport),
            array_keys($changed = self::changesSinceReview($application)),
            $changed,
        );

        return array_values(array_filter([
            $changes !== []
                ? 'Butiran jururawat berubah selepas semakan direkod: '.implode(', ', $changes).'. Pastikan '.($application->isElective() ? 'pengesahan' : 'pengesahan dan peperiksaan').' masih milik orang ini, kemudian simpan semula Rekod semakan.'
                : null,
            self::newPassportWarning($application, $showsPassport),
        ]));
    }

    /**
     * A renewal may carry a new passport number, which replaces the one on record once it is approved.
     */
    private static function newPassportWarning(TpcCertificateApplication $application, bool $showsPassport): ?string
    {
        $onRecord = $application->type === 'RT' ? $application->nurse?->passport_no : null;

        if ($onRecord === null || $application->passport_no === null || $onRecord === $application->passport_no) {
            return null;
        }

        return 'No. pasport baharu'.($showsPassport ? ": {$onRecord} → {$application->passport_no}" : '').'. Semak salinan pasport.';
    }

    /**
     * @param  array{0: string, 1: string}  $values
     */
    private static function describe(string $field, array $values, bool $showsPassport): string
    {
        if ($field === 'pasport' && ! $showsPassport) {
            return self::LABELS[$field];
        }

        if ($field === 'tarikh_lahir') {
            $values = array_map(fn (string $date): string => $date === '' ? '-' : Carbon::parse($date)->format('d/m/Y'), $values);
        }

        return self::LABELS[$field].' '.implode(' → ', $values);
    }
}
