<?php

namespace App\Support\Registration;

use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\Rule;

/**
 * Retention of name (BF-JR-PA-NR): keeps a nurse who does not practise on the register, for up to three years at a time.
 */
class RonKind extends ApplicationKind
{
    public const MAX_YEARS = 3;

    public const FIRST = 'baharu';

    public const RENEWAL = 'pembaharuan';

    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        self::FIRST => 'RON baharu',
        self::RENEWAL => 'Pembaharuan RON',
    ];

    /**
     * @var array<string, string>
     */
    public const REASONS = [
        'belajar_luar_negara' => 'Belajar di luar negara',
        'kerja_luar_negara' => 'Bekerja di luar negara',
        'kerja_bidang_lain' => 'Bekerja dalam bidang lain',
        'cuti_sakit' => 'Cuti sakit panjang',
        'pesara' => 'Pesara',
        'tidak_bekerja' => 'Tidak bekerja',
        'lain_lain' => 'Lain-lain',
    ];

    /**
     * What to ask about a reason that does not explain itself.
     *
     * @var array<string, string>
     */
    private const DETAILS = [
        'belajar_luar_negara' => 'Negara',
        'kerja_luar_negara' => 'Negara',
        'kerja_bidang_lain' => 'Bidang kerja',
        'cuti_sakit' => 'Penyakit',
        'lain_lain' => 'Nyatakan',
    ];

    /**
     * @var array<string, array{0: string, 1: string}>
     */
    private const PROOFS = [
        'belajar_luar_negara' => ['surat_tawaran_universiti', 'Surat tawaran universiti'],
        'cuti_sakit' => ['surat_cuti_sakit', 'Surat cuti sakit'],
        'pesara' => ['surat_pencen', 'Surat pencen'],
    ];

    private const REGISTERED_NURSE_FEE_SEN = 2500;

    private const OTHER_NURSE_FEE_SEN = 1000;

    /**
     * Last month in which a RON can be submitted.
     */
    private const CLOSES_AFTER_MONTH = 9;

    /**
     * Label of the detail a reason needs, or null when it needs none.
     */
    public static function detailLabel(?string $reason): ?string
    {
        return self::DETAILS[$reason] ?? null;
    }

    public function steps(): array
    {
        return [
            '01' => 'Hantar permohonan',
            '02' => 'Semak kes tatatertib',
            '03' => 'Semakan Unit APC',
            '04' => 'Betulkan permohonan',
            '05' => 'Bayaran',
            '06' => 'Kelulusan',
            '07' => 'Batalkan APC',
            '08' => 'Surat RON',
        ];
    }

    public function step(string $stage): string
    {
        return match ($stage) {
            'submit' => '01',
            'review' => '03',
            'correct' => '04',
            'bill', 'pay' => '05',
            'decide' => '06',
            'replace' => '07',
            'issue' => '08',
        };
    }

    public function licenseCode(): string
    {
        return 'RON';
    }

    /**
     * The dates only matter for the first submission, so an application sent back in September can be corrected in October.
     */
    public function block(Nurse $nurse, ?RegistrationApplication $current = null): ?string
    {
        $common = $this->commonBlock($nurse, $current);

        if ($common !== null || $current?->submitted_at !== null) {
            return $common;
        }

        $validUntil = $this->validUntil($nurse);

        return match (true) {
            $validUntil !== null => "RON anda sah hingga {$validUntil->format('d/m/Y')}. Permohonan berikutnya dibuka pada 1 Januari ".($validUntil->year + 1).'.',
            now()->month > self::CLOSES_AFTER_MONTH => 'Permohonan RON dibuka dari 1 Januari hingga 30 September.',
            default => null,
        };
    }

    public function defaults(Nurse $nurse): array
    {
        return [
            'year' => now()->year,
            'apc_type_id' => $this->defaultTypeId($nurse),
            'form_data' => $this->contactDefaults($nurse),
        ];
    }

    /**
     * Only a RON that follows another without a break is a renewal. After returning to practice, the reason is proven anew.
     */
    public function snapshot(RegistrationApplication $application): array
    {
        $year = ($application->submitted_at ?? now())->year;

        return [
            ...$this->identity($application->nurse),
            'year' => $year,
            'category' => ApcYears::covering($application->nurse, 'RON', $year - 1)->isNotEmpty() ? self::RENEWAL : self::FIRST,
        ];
    }

    public function fields(): array
    {
        return [
            ...self::CONTACT_FIELDS,
            'sebab' => 'Sebab memohon RON',
            'butiran_sebab' => 'Butiran sebab',
            ...self::DISCIPLINE_FIELDS,
        ];
    }

    public function answer(string $field, mixed $value): string
    {
        return $field === 'sebab' ? self::REASONS[$value] ?? '-' : parent::answer($field, $value);
    }

    public function summary(RegistrationApplication $application): array
    {
        return [
            'Tempoh RON' => $application->years.' tahun, hingga 31/12/'.($application->year + $application->years - 1),
            'Jenis permohonan' => self::CATEGORIES[$application->category] ?? null,
        ];
    }

    public function rules(RegistrationApplication $application): array
    {
        return [
            ...$this->commonRules(),
            'years' => ['required', 'integer', 'between:1,'.self::MAX_YEARS],
            'form_data.sebab' => ['required', Rule::in(array_keys(self::REASONS))],
            'form_data.butiran_sebab' => ['nullable', 'required_if:form_data.sebab,'.implode(',', array_keys(self::DETAILS)), 'string', 'max:500'],
        ];
    }

    public function attachments(RegistrationApplication $application): array
    {
        $required = ['perakuan_pendaftaran' => 'Perakuan Pendaftaran LJM'];
        $reason = $application->form_data['sebab'] ?? null;

        if ($application->category !== self::RENEWAL && $reason !== null) {
            if (isset(self::PROOFS[$reason])) {
                [$proof, $label] = self::PROOFS[$reason];
                $required[$proof] = $label;
            } elseif ($this->heldRecentApc($application)) {
                $required['surat_peletakan_jawatan'] = 'Surat peletakan jawatan';
            }
        }

        return [
            ...array_map(fn (string $label): array => ['label' => $label, 'isRequired' => true], $required),
            'lain' => ['label' => 'Dokumen lain (jika ada)', 'isRequired' => false],
        ];
    }

    public function attachmentNames(): array
    {
        return ['perakuan_pendaftaran', ...array_column(self::PROOFS, 0), 'surat_peletakan_jawatan', 'lain'];
    }

    public function reviewChecks(RegistrationApplication $application): array
    {
        return ['dokumen' => 'Maklumat dan lampiran lengkap serta betul.'];
    }

    public function fee(RegistrationApplication $application): ?array
    {
        $yearly = $application->apcType?->code === 'JB' ? self::REGISTERED_NURSE_FEE_SEN : self::OTHER_NURSE_FEE_SEN;

        return ["Yuran RON {$application->years} tahun", $yearly * $application->years];
    }

    public function period(RegistrationApplication $application, CarbonInterface $approvedOn): array
    {
        return [
            $approvedOn->toImmutable()->startOfDay(),
            CarbonImmutable::create($application->year + $application->years - 1, 12, 31),
        ];
    }

    /**
     * Whoever is only retained on the register may not practise, so every APC ends.
     */
    public function replaces(RegistrationApplication $application, NurseLicense $license): bool
    {
        return $license->licenseType?->code === 'APC';
    }

    public function render(RegistrationApplication $application, ?NurseLicense $license): string
    {
        return RonLetter::render($application, $license);
    }

    private function validUntil(Nurse $nurse): ?CarbonInterface
    {
        return ApcYears::covering($nurse, 'RON', now()->year)
            ->map(fn (NurseLicense $license): ?CarbonInterface => $license->expires_at)
            ->filter(fn (?CarbonInterface $expiresAt): bool => (bool) $expiresAt?->gte(now()->startOfDay()))
            ->max();
    }

    private function heldRecentApc(RegistrationApplication $application): bool
    {
        return ApcYears::covering($application->nurse, 'APC', $application->year)
            ->concat(ApcYears::covering($application->nurse, 'APC', $application->year - 1))
            ->isNotEmpty();
    }
}
