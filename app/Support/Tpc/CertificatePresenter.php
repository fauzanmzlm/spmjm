<?php

namespace App\Support\Tpc;

use App\Models\Payment;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcCertificateEvent;
use App\Models\User;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\PaymentLedger;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * What the detail page shows of a certificate application, reduced to what this user may know.
 */
readonly class CertificatePresenter
{
    /**
     * @var array<string, string>
     */
    private const STEPS = [
        '01' => 'Hantar permohonan',
        '02' => 'Bayar RM50',
        '03' => 'Resit dilampirkan',
        '04' => 'Semakan Unit TPC',
        '05' => 'Bayar RM70',
        '06' => 'Jana sijil',
        '07' => 'Pengesahan Pendaftar',
        '08' => 'Cetak kad',
    ];

    private bool $isFacility;

    public function __construct(
        private TpcCertificateApplication $application,
        private User $user,
    ) {
        $this->isFacility = $user->isRole('fasiliti');
    }

    /**
     * @return list<array{code: string, label: string, isCurrent: bool, isComplete: bool}>
     */
    public function steps(): array
    {
        $current = $this->currentStep();
        $reached = $current ?? $this->stoppedAt();

        return array_map(fn (string $code): array => [
            'code' => $code,
            'label' => self::STEPS[$code],
            'isCurrent' => $code === $current,
            'isComplete' => $reached === null || $code < $reached,
        ], array_keys(self::STEPS));
    }

    /**
     * Why the application is back with the facility, or the certificate back with the TPC unit.
     *
     * @return array{title: string, note: string|null}|null
     */
    public function notice(): ?array
    {
        $return = $this->application->lastReturn();

        if ($return) {
            return ['title' => "Dipulangkan {$return->created_at->format('d/m/Y')}", 'note' => $return->note];
        }

        if ($this->isFacility || $this->application->status !== TpcCertificateApplication::STATUS_GENERATION) {
            return null;
        }

        $latest = $this->application->events()->latest('id')->first();

        return $latest?->step === '07'
            ? ['title' => "Dikembalikan oleh Pendaftar {$latest->created_at->format('d/m/Y')}", 'note' => $latest->note]
            : null;
    }

    /**
     * Whether the facility has a bill to pay but no way to pay it here.
     */
    public function isPaymentUnavailable(): bool
    {
        return CertificateWorkflow::canPay($this->user, $this->application) && ! PaymentLedger::simulationEnabled();
    }

    /**
     * @return list<string>
     */
    public function warnings(): array
    {
        return $this->isFacility ? [] : [
            ...CertificateIdentity::warnings($this->application, showsPassport: ! $this->user->isRole('auditor')),
            ...CertificateCriteria::warnings($this->application),
        ];
    }

    public function statusColor(): string
    {
        return $this->application->statusColor();
    }

    /**
     * @return array<string, string>
     */
    public function summary(): array
    {
        $application = $this->application;
        $certificate = $application->certificate;

        return array_filter([
            'Status' => $application->statusLabel(),
            'Jururawat' => $application->nurse_name,
            'No. TPC' => $certificate?->tpc_no ?? $this->knownTpcNo(),
            'Fasiliti' => $application->facility->name,
            'Tempat penempatan' => $application->isElective() ? $application->placeOfPractice() : null,
            'Dihantar' => $application->submitted_at?->format('d/m/Y'),
            'No. rujukan XPats' => $application->xpats_ref,
            'Sah' => $certificate ? $this->period($certificate) : null,
            'Pendaftar' => $certificate?->registrar_name,
            'Kad pertama dicetak' => $certificate?->printed_at?->format('d/m/Y'),
            'Sijil' => $certificate?->cancelled_on ? "Dibatalkan {$certificate->cancelled_on->format('d/m/Y')}" : null,
            'Alasan' => $certificate?->cancelled_reason ?? $application->outcome_reason,
        ], filled(...));
    }

    /**
     * The certificate that a renewal follows: the one on record, or the older one the facility declared.
     *
     * @return array{facts: array<string, string>, isDeclared: bool}|null
     */
    public function previousCertificate(): ?array
    {
        $application = $this->application;

        if ($application->type !== 'RT') {
            return null;
        }

        if ($application->usesLegacyCertificate()) {
            return ['isDeclared' => true, 'facts' => [
                'No. TPC' => $this->text($application->legacy_tpc_no),
                'Tarikh TPC pertama' => $this->date($application->legacy_first_certified_on),
                'Tarikh tamat' => $this->date($application->legacy_expires_on),
            ]];
        }

        $certificate = $application->nurse->certificates()
            ->forEmployment()
            ->where('facility_id', $application->facility_id)
            ->where(fn (Builder $earlier): Builder => $earlier
                ->whereNull('tpc_certificate_application_id')
                ->orWhere('tpc_certificate_application_id', '<', $application->id))
            ->where(fn (Builder $kept): Builder => $kept
                ->whereNull('cancelled_on')
                ->orWhereDate('cancelled_on', '>', $application->created_at))
            ->orderByDesc('expires_on')
            ->first();

        return ['isDeclared' => false, 'facts' => [
            'No. TPC' => $application->nurse->tpc_no,
            'Tarikh TPC pertama' => $this->date($application->nurse->first_certified_on),
            'Sah' => $certificate ? $this->period($certificate) : '-',
        ]];
    }

    /**
     * The filled-in form, section by section.
     *
     * @return array<string, array<string, string>>
     */
    public function details(): array
    {
        $sections = [];

        foreach (CertificateFormCatalog::sectionsFor($this->application->type) as $title => $fields) {
            foreach ($fields as $field) {
                $sections[$title][Labels::titleCase(CertificateFormCatalog::FIELDS[$field])] = $this->answer($field);
            }
        }

        return $sections;
    }

    public function reviewHeading(): string
    {
        return $this->application->isElective() ? 'Pengesahan dari Negara Asal' : 'Pengesahan dari Negara Asal dan Peperiksaan';
    }

    public function hasReview(): bool
    {
        return $this->application->needsReview();
    }

    /**
     * What has been received from the home board so far. The grounds for an exemption stay within the ministry.
     *
     * @return array<string, string>
     */
    public function review(): array
    {
        $review = $this->application->review_data ?? [];
        $outcome = $review['exam_outcome'] ?? null;
        $facts = [];

        foreach (CertificateFormCatalog::reviewFieldsFor($this->application->type) as $field => $label) {
            $isHidden = match ($field) {
                'exam_passed_on' => $outcome !== 'lulus',
                'exam_exemption_reason' => $outcome !== 'dikecualikan' || $this->isFacility,
                default => false,
            };

            if (! $isHidden) {
                $value = $review[$field] ?? null;
                $facts[Labels::titleCase($label)] = match (true) {
                    blank($value) => 'Belum direkod',
                    str_ends_with($field, '_on') => $this->date($value),
                    $field === 'exam_outcome' => CertificateFormCatalog::EXAM_OUTCOMES[$value] ?? '-',
                    default => $this->text($value),
                };
            }
        }

        return $facts;
    }

    /**
     * Copies sent by the home board, which only the ministry keeps.
     *
     * @return list<array{label: string, files: list<array{name: string, url: string|null}>}>
     */
    public function reviewAttachments(): array
    {
        return $this->isFacility ? [] : $this->files(
            CertificateFormCatalog::reviewAttachmentsFor($this->application->type),
            $this->application->review_attachments ?? [],
            $this->application->review_attachment_names ?? [],
        );
    }

    /**
     * Every required attachment, and the optional ones that were uploaded.
     *
     * @return list<array{label: string, files: list<array{name: string, url: string|null}>}>
     */
    public function attachments(): array
    {
        $uploaded = $this->application->attachments ?? [];
        $kinds = [
            ...CertificateFormCatalog::requiredAttachments($this->application),
            ...array_filter(CertificateFormCatalog::optionalAttachments($this->application), fn (string $kind): bool => filled($uploaded[$kind] ?? null)),
        ];

        return $this->files(
            array_intersect_key(CertificateFormCatalog::ATTACHMENTS, array_flip($kinds)),
            $uploaded,
            $this->application->attachment_names ?? [],
        );
    }

    public function attachmentsLabel(): string
    {
        $attachments = $this->attachments();
        $complete = count(array_filter($attachments, fn (array $attachment): bool => $attachment['files'] !== []));

        return "Lampiran ({$complete}/".count($attachments).')';
    }

    /**
     * @return list<array{description: string, number: string, amount: string, status: string, isPaid: bool, isSimulated: bool, linkLabel: string, url: string}>
     */
    public function payments(): array
    {
        return $this->application->payments()->orderBy('id')->get()->map(fn (Payment $payment): array => [
            'description' => $payment->description,
            'number' => $payment->receipt_no ?? $payment->bill_no,
            'amount' => $payment->amountLabel(),
            'status' => match (true) {
                $payment->isPaid() => "Dibayar {$payment->paid_at->format('d/m/Y')}",
                $payment->failed_attempts > 0 => "Belum dibayar · {$payment->failed_attempts} percubaan gagal",
                default => 'Belum dibayar',
            },
            'isPaid' => $payment->isPaid(),
            'isSimulated' => $payment->isSimulated(),
            'linkLabel' => $payment->isPaid() ? 'Lihat resit' : 'Lihat bil',
            'url' => route('tpc.certificate.payment', [$this->application, $payment]),
        ])->all();
    }

    /**
     * Who declared the form to be true. A corrected application is declared again, so the date is that of the last time.
     *
     * @return array<string, string>
     */
    public function declaration(): array
    {
        $declaredAt = $this->application->events()->where('step', '01')->latest('id')->first()?->created_at ?? $this->application->submitted_at;

        return [
            'Nama' => $this->text($this->application->declaration_name),
            'Jawatan' => $this->text($this->application->declaration_position),
            'Tarikh' => $declaredAt?->format('d/m/Y') ?? '-',
        ];
    }

    /**
     * @return list<array{code: string, action: string, note: string|null, actor: string, time: string}>
     */
    public function history(): array
    {
        return $this->application->events()
            ->with('actor')
            ->when($this->isFacility, fn (Builder $query): Builder => $query->where('is_internal', false))
            ->orderBy('id')
            ->get()
            ->map(fn (TpcCertificateEvent $event): array => [
                'code' => "BF-SJ-TPC-{$this->application->type}-{$event->step}",
                'action' => $event->action,
                'note' => $event->note,
                'actor' => $event->actor?->name ?? '-',
                'time' => $event->created_at->format('d/m/Y H:i'),
            ])
            ->all();
    }

    /**
     * An application that was returned stays at the review step until the facility has corrected it.
     */
    private function currentStep(): ?string
    {
        return match ($this->application->status) {
            TpcCertificateApplication::STATUS_DRAFT => '01',
            TpcCertificateApplication::STATUS_PROCESSING_FEE => '02',
            TpcCertificateApplication::STATUS_REVIEW, TpcCertificateApplication::STATUS_INCOMPLETE => '04',
            TpcCertificateApplication::STATUS_CERTIFICATE_FEE => '05',
            TpcCertificateApplication::STATUS_GENERATION => '06',
            TpcCertificateApplication::STATUS_APPROVAL => '07',
            TpcCertificateApplication::STATUS_DONE => $this->isWaitingForPrint() ? '08' : null,
            default => null,
        };
    }

    /**
     * The step at which a rejected, closed or cancelled application ended, or null for one that went all the way.
     */
    private function stoppedAt(): ?string
    {
        if ($this->application->status === TpcCertificateApplication::STATUS_DONE) {
            return $this->application->certificate?->printed_at ? null : '08';
        }

        return $this->application->events()->latest('id')->value('step') ?? array_key_first(self::STEPS);
    }

    /**
     * A card that was cancelled before it was printed will never be.
     */
    private function isWaitingForPrint(): bool
    {
        $certificate = $this->application->certificate;

        return $certificate?->printed_at === null && $certificate?->cancelled_on === null;
    }

    /**
     * A nurse may be on record through another facility. This one learns the number from the certificate, not by
     * typing in a passport number.
     */
    private function knownTpcNo(): ?string
    {
        return $this->isFacility
            ? $this->application->nurse?->tpc_no ?? $this->application->legacy_tpc_no
            : $this->application->knownTpcNo();
    }

    /**
     * Auditors see which files there are, but may not open them.
     *
     * @param  array<string, string>  $labels
     * @param  array<string, list<string>>  $paths
     * @param  array<string, array<string, string>>  $names
     * @return list<array{label: string, files: list<array{name: string, url: string|null}>}>
     */
    private function files(array $labels, array $paths, array $names): array
    {
        $canOpen = CertificateAccess::canOpenFiles($this->user, $this->application);

        return array_map(fn (string $kind, string $label): array => [
            'label' => $label,
            'files' => array_map(fn (string $path, int $index): array => [
                'name' => $names[$kind][$path] ?? basename($path),
                'url' => $canOpen ? route('tpc.certificate.attachment', [$this->application, $kind, $index]) : null,
            ], $paths[$kind] ?? [], array_keys($paths[$kind] ?? [])),
        ], array_keys($labels), $labels);
    }

    private function answer(string $field): string
    {
        $value = $this->application->form_data[$field] ?? null;

        return match (true) {
            $field === 'pasport' && $this->user->isRole('auditor') => AccessScope::maskIc($value, $this->user),
            $field === 'kelayakan' => CertificateFormCatalog::QUALIFICATIONS[$value] ?? '-',
            in_array($field, CertificateFormCatalog::DATE_FIELDS, true) => $this->date($value),
            default => $this->text($value),
        };
    }

    private function period(TpcCertificate $certificate): string
    {
        return "{$certificate->starts_on->format('d/m/Y')} hingga {$certificate->expires_on->format('d/m/Y')}";
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) && filled($value) ? (string) $value : '-';
    }

    private function date(CarbonInterface|string|null $value): string
    {
        return filled($value) ? Carbon::parse($value)->format('d/m/Y') : '-';
    }
}
