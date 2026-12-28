<?php

namespace App\Support\Registration;

use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\Rule;

/**
 * Annual practising certificate (BF-JR-PA-NA), after the board's checklists BKJ-BOR-DAF/APC-02 and APC-03.
 */
class ApcKind extends ApplicationKind
{
    private const LATE_FINE_SEN = 1000;

    private const REGISTERED_NURSE_FEE_SEN = 1000;

    private const OTHER_NURSE_FEE_SEN = 500;

    /**
     * The oldest last APC an applicant can declare.
     */
    private const EARLIEST_YEAR = 1950;

    public function steps(): array
    {
        return [
            '01' => 'Hantar permohonan',
            '02' => 'Semak kes tatatertib',
            '03' => 'Semak mata CPD',
            '04' => 'Batalkan APC atau RON lama',
            '05' => 'Pengesahan majikan',
            '06' => 'Betulkan permohonan',
            '07' => 'Jana bil',
            '08' => 'Bayaran',
            '09' => 'Kelulusan',
            '10' => 'Sijil APC',
        ];
    }

    public function step(string $stage): string
    {
        return match ($stage) {
            'submit' => '01',
            'replace' => '04',
            'review' => '05',
            'correct' => '06',
            'bill' => '07',
            'pay' => '08',
            'decide' => '09',
            'issue' => '10',
        };
    }

    public function licenseCode(): string
    {
        return 'APC';
    }

    /**
     * Once submitted, the year was open and stays so.
     */
    public function block(Nurse $nurse, ?RegistrationApplication $current = null): ?string
    {
        return $this->commonBlock($nurse, $current) ?? match (true) {
            ! $nurse->isActive() => 'Permohonan APC hanya untuk jururawat yang masih berkhidmat. Mohon RON jika anda tidak lagi bekerja sebagai jururawat.',
            $nurse->facility_id === null => 'Fasiliti anda belum direkod. Minta HR kemas kini.',
            $current?->submitted_at === null && $this->openYears($nurse) === [] => ApcYears::closedReason($nurse),
            default => null,
        };
    }

    public function openYears(Nurse $nurse): array
    {
        return ApcYears::available($nurse);
    }

    public function defaults(Nurse $nurse): array
    {
        return [
            'year' => $this->openYears($nurse)[0] ?? null,
            'apc_type_id' => $this->defaultTypeId($nurse),
            'form_data' => [...$this->contactDefaults($nurse), 'jawatan' => $nurse->grade?->name],
        ];
    }

    public function snapshot(RegistrationApplication $application): array
    {
        $declaredYear = $application->form_data['tahun_apc_terakhir'] ?? null;

        return [
            ...$this->identity($application->nurse),
            'category' => $application->year === null
                ? null
                : ApcYears::category($application->nurse, $application->year, is_numeric($declaredYear) ? (int) $declaredYear : null),
        ];
    }

    public function fields(): array
    {
        return [
            ...self::CONTACT_FIELDS,
            'jawatan' => 'Jawatan dan gred',
            'no_apc_terakhir' => 'No. APC terakhir',
            'tahun_apc_terakhir' => 'Tahun APC terakhir',
            'mata_tambahan' => 'Mata CPD yang belum direkod',
            ...self::DISCIPLINE_FIELDS,
        ];
    }

    public function summary(RegistrationApplication $application): array
    {
        return [
            'Tahun APC' => $application->year === null ? null : (string) $application->year,
            'Jenis permohonan' => ApcYears::LABELS[$application->category] ?? null,
        ];
    }

    public function rules(RegistrationApplication $application): array
    {
        return [
            ...$this->commonRules(),
            'year' => ['required', ...($application->submitted_at === null ? [Rule::in($this->openYears($application->nurse))] : [])],
            'form_data.jawatan' => ['required', 'string', 'max:150'],
            'form_data.no_apc_terakhir' => ['nullable', 'required_with:form_data.tahun_apc_terakhir', 'string', 'max:50'],
            'form_data.tahun_apc_terakhir' => [
                'nullable', 'required_with:form_data.no_apc_terakhir', 'integer',
                'between:'.self::EARLIEST_YEAR.','.($application->year - 1),
            ],
            'form_data.mata_tambahan' => ['nullable', 'integer', 'between:0,100'],
        ];
    }

    public function problems(RegistrationApplication $application): array
    {
        if ($application->year === null || ! CpdPoints::isRequired($application) || CpdPoints::total($application) >= CpdPoints::REQUIRED) {
            return [];
        }

        [$from, $to] = CpdPoints::window($application->year);

        return ['form_data.mata_tambahan' => sprintf(
            'Mata CPD anda %d daripada %d bagi %s hingga %s. Hadiri kursus CPD dahulu, atau isi mata yang belum direkod.',
            CpdPoints::total($application),
            CpdPoints::REQUIRED,
            $from->format('d/m/Y'),
            $to->format('d/m/Y'),
        )];
    }

    public function attachments(RegistrationApplication $application): array
    {
        $required = match ($application->category) {
            ApcYears::FIRST => [
                'surat_majikan' => 'Surat majikan',
                'perakuan_pendaftaran' => 'Perakuan Pendaftaran LJM',
                'surat_lantikan_spa' => 'Surat lantikan SPA',
            ],
            ApcYears::RENEWAL => [
                ...(CpdPoints::isRequired($application) ? ['cpd_lb' => 'Borang CPD-LB'] : []),
                ...(ApcYears::covering($application->nurse, 'APC', $application->year - 1)->isEmpty() ? ['apc_terakhir' => 'Salinan APC terakhir'] : []),
            ],
            ApcYears::FROM_RON, ApcYears::LAPSED => ['surat_majikan' => 'Surat tawaran majikan'],
            ApcYears::NEW_EMPLOYER => ['surat_majikan' => 'Surat majikan baharu'],
            default => [],
        };

        return [
            ...array_map(fn (string $label): array => ['label' => $label, 'isRequired' => true], $required),
            'lain' => ['label' => 'Dokumen lain (jika ada)', 'isRequired' => false],
        ];
    }

    public function attachmentNames(): array
    {
        return ['surat_majikan', 'perakuan_pendaftaran', 'surat_lantikan_spa', 'cpd_lb', 'apc_terakhir', 'lain'];
    }

    /**
     * A category that escapes CPD and the fine rests on there being no APC last year, which only the employer can tell.
     */
    public function reviewChecks(RegistrationApplication $application): array
    {
        $previousYear = $application->year - 1;

        return [
            'perkhidmatan' => "Jururawat ini berkhidmat di {$application->facility?->name}.",
            ...(CpdPoints::isRequired($application) ? [
                'cpd' => 'Mata CPD ('.CpdPoints::total($application).') telah disemak dengan rekod myCPD atau borang CPD-LB.',
            ] : []),
            ...(in_array($application->category, [ApcYears::FIRST, ApcYears::LAPSED], true) ? [
                'kategori' => "Jururawat ini tidak memegang APC {$previousYear}.",
            ] : []),
            'dokumen' => 'Maklumat dan lampiran lengkap serta betul.',
        ];
    }

    /**
     * The certificate names the workplace the employer vouched for.
     */
    public function reviewBlock(RegistrationApplication $application): ?string
    {
        return $application->facility_id === $application->nurse->facility_id
            ? parent::reviewBlock($application)
            : 'Fasiliti jururawat telah berubah. Pulangkan permohonan untuk dikemas kini.';
    }

    public function reviewFigures(RegistrationApplication $application): array
    {
        return CpdPoints::isRequired($application) ? ['mata_cpd' => CpdPoints::total($application)] : [];
    }

    public function fee(RegistrationApplication $application): ?array
    {
        $fee = match (true) {
            ! config('spmjm.registration.charge_kkm_apc_fee') => 0,
            $application->apcType?->code === 'JB' => self::REGISTERED_NURSE_FEE_SEN,
            default => self::OTHER_NURSE_FEE_SEN,
        };
        $fine = $this->isLate($application) ? self::LATE_FINE_SEN : 0;

        return match (true) {
            $fee + $fine === 0 => null,
            $fine === 0 => ['Yuran APC', $fee],
            $fee === 0 => ['Denda lewat pembaharuan APC', $fine],
            default => ['Yuran APC dan denda lewat', $fee + $fine],
        };
    }

    public function period(RegistrationApplication $application, CarbonInterface $approvedOn): array
    {
        return [
            CarbonImmutable::create($application->year)->max($approvedOn->toImmutable()->startOfDay()),
            CarbonImmutable::create($application->year, 12, 31),
        ];
    }

    /**
     * Any RON, and an APC of the same year, which was for another employer.
     */
    public function replaces(RegistrationApplication $application, NurseLicense $license): bool
    {
        return match ($license->licenseType?->code) {
            'RON' => true,
            'APC' => $license->coversYear($application->year),
            default => false,
        };
    }

    public function licenseDetails(RegistrationApplication $application): array
    {
        return [
            'apc_type_id' => $application->apc_type_id,
            'facility_id' => $application->facility_id,
            'practice_place' => $application->facility?->name,
            'cpd_points' => $application->review_data['mata_cpd'] ?? null,
        ];
    }

    public function render(RegistrationApplication $application, ?NurseLicense $license): string
    {
        return ApcCertificate::render($application, $license);
    }

    /**
     * Renewals are due by 30 September. The first submission counts, so a slow review costs the nurse nothing, and
     * nobody is fined whose last APC was itself issued after that date.
     */
    private function isLate(RegistrationApplication $application): bool
    {
        if ($application->category !== ApcYears::RENEWAL) {
            return false;
        }

        $dueBy = CarbonImmutable::create($application->year - 1, 9, 30)->endOfDay();
        $isLastApcLate = ApcYears::covering($application->nurse, 'APC', $application->year - 1)
            ->contains(fn (NurseLicense $license): bool => (bool) $license->issued_at?->gt($dueBy));

        return ! $isLastApcLate && ($application->submitted_at ?? now())->gt($dueBy);
    }
}
