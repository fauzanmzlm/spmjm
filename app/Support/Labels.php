<?php

namespace App\Support;

class Labels
{
    /**
     * @var list<string>
     */
    private const SMALL_WORDS = [
        'dan', 'atau', 'serta',
        'di', 'ke', 'dari', 'daripada', 'kepada', 'pada', 'untuk', 'dengan', 'dalam',
        'oleh', 'bagi', 'tentang', 'antara', 'tanpa', 'hingga', 'sampai', 'melalui',
        'terhadap', 'mengenai', 'yang',
        'and', 'or', 'of', 'the', 'a', 'an', 'in', 'on', 'at', 'to', 'for', 'with',
        'from', 'by',
    ];

    public static function titleCase(string $label): string
    {
        $parts = preg_split('/(\s+|\/)/u', $label, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return $label;
        }

        $wordIndexes = [];

        foreach ($parts as $index => $part) {
            if ($part !== '' && preg_match('/^(\s+|\/)$/u', $part) !== 1) {
                $wordIndexes[] = $index;
            }
        }

        $firstWordIndex = $wordIndexes[0] ?? null;
        $lastWordIndex = $wordIndexes === [] ? null : $wordIndexes[array_key_last($wordIndexes)];

        foreach ($parts as $index => $part) {
            $parts[$index] = self::titleCasePart(
                $part,
                $index === $firstWordIndex || $index === $lastWordIndex,
            );
        }

        return implode('', $parts);
    }

    public static function get(?string $value, array $map): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return $map[$value] ?? $value;
    }

    public static function approvalStatus(?string $value): string
    {
        return self::get($value, [
            'pending' => 'Menunggu',
            'approved' => 'Lulus',
            'rejected' => 'Ditolak',
        ]);
    }

    public static function requestType(?string $value): string
    {
        return self::get($value, [
            'profile' => 'Profil',
            'document' => 'Dokumen',
        ]);
    }

    public static function role(?string $value): string
    {
        return self::get($value, [
            'nurse' => 'Jururawat',
            'matron' => 'Matron',
            'hr' => 'HR',
            'auditor' => 'Juruaudit',
            'admin' => 'Admin',
        ]);
    }

    public static function employment(?string $value): string
    {
        return self::get($value, [
            'tetap' => 'Tetap',
            'kontrak' => 'Kontrak',
            'sementara' => 'Sementara',
        ]);
    }

    public static function nurseStatus(?string $value): string
    {
        return self::get($value, [
            'aktif' => 'Aktif',
            'tidak_aktif' => 'Tidak aktif',
            'digantung' => 'Digantung',
            'meninggal' => 'Meninggal Dunia',
        ]);
    }

    public static function deathSource(?string $value): string
    {
        return self::get($value, [
            'jpn' => 'JPN',
            'import' => 'Import',
            'manual' => 'Manual',
        ]);
    }

    public static function verification(?string $value): string
    {
        return self::get($value, [
            'pending' => 'Menunggu',
            'verified' => 'Disahkan',
            'rejected' => 'Ditolak',
        ]);
    }

    public static function privilege(?string $value): string
    {
        return self::get($value, [
            'supervised' => 'Diselia',
            'independent' => 'Bebas',
        ]);
    }

    public static function licenseStatus(?string $value): string
    {
        return self::get($value, [
            'aktif' => 'Aktif',
            'luput' => 'Luput',
            'digantung' => 'Digantung',
        ]);
    }

    public static function auditAction(?string $value): string
    {
        return self::get($value, [
            'view' => 'Lihat',
            'view_sensitive' => 'Lihat sensitif',
            'update' => 'Kemaskini',
            'delete' => 'Padam',
            'export' => 'Eksport',
            'download' => 'Muat turun',
            'submit' => 'Hantar',
            'approved' => 'Lulus',
            'rejected' => 'Tolak',
        ]);
    }

    public static function auditTarget(?string $value): string
    {
        return self::get($value, [
            'App\\Models\\Nurse' => 'Jururawat',
            'App\\Models\\NurseLicense' => 'Lesen',
            'App\\Models\\NurseDocument' => 'Dokumen',
            'App\\Models\\NursePlacement' => 'Penempatan',
            'App\\Models\\NurseCredential' => 'Credentialing',
            'App\\Models\\NurseQualification' => 'Kelayakan',
            'App\\Models\\NurseWorkExperience' => 'Pengalaman bekerja',
            'App\\Models\\NurseEmployer' => 'Majikan',
            'App\\Models\\NurseSickLeave' => 'Cuti sakit',
            'App\\Models\\NurseTrainingTranscript' => 'Latihan transkrip',
            'App\\Models\\ApprovalRequest' => 'Permintaan',
            'App\\Models\\User' => 'Pengguna',
            'App\\Models\\AuditLog' => 'Jejak audit',
        ]);
    }

    private static function titleCasePart(string $part, bool $isFirstOrLast): string
    {
        if ($part === '' || preg_match('/^(\s+|\/)$/u', $part) === 1) {
            return $part;
        }

        $lettersAndDigits = preg_replace('/[^\p{L}\p{N}]+/u', '', $part) ?? '';

        if (
            mb_strlen($lettersAndDigits) >= 2
            && preg_match('/\p{L}/u', $lettersAndDigits) === 1
            && $lettersAndDigits === mb_strtoupper($lettersAndDigits)
        ) {
            return $part;
        }

        if (! $isFirstOrLast && in_array(mb_strtolower($lettersAndDigits), self::SMALL_WORDS, true)) {
            return mb_strtolower($part);
        }

        $lower = mb_strtolower($part);
        $length = mb_strlen($lower);

        for ($index = 0; $index < $length; $index++) {
            $character = mb_substr($lower, $index, 1);

            if (preg_match('/\p{L}/u', $character) === 1) {
                return mb_substr($lower, 0, $index).mb_strtoupper($character).mb_substr($lower, $index + 1);
            }
        }

        return $lower;
    }
}
