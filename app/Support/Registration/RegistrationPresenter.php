<?php

namespace App\Support\Registration;

use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use App\Models\RegistrationEvent;
use App\Models\User;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\PaymentLedger;

/**
 * What the detail page shows of an application, reduced to what this user may know.
 */
readonly class RegistrationPresenter
{
    public const NO_REFUND = 'Bayaran tidak akan dikembalikan jika permohonan ditolak.';

    private ApplicationKind $kind;

    private bool $isApplicant;

    /**
     * Observers see that an application exists and how far it is, not the form, the attachments or why a RON is asked for.
     */
    private bool $canOpenFiles;

    public function __construct(
        private RegistrationApplication $application,
        private User $user,
    ) {
        $this->kind = ApplicationKind::for($application->kind);
        $this->isApplicant = RegistrationAccess::isApplicant($user, $application);
        $this->canOpenFiles = RegistrationAccess::canOpenFiles($user, $application);
    }

    public function showsForm(): bool
    {
        return $this->canOpenFiles;
    }

    /**
     * The steps people take. The payment is left out when there is nothing to pay.
     *
     * @return list<array{code: string, label: string, isCurrent: bool, isComplete: bool}>
     */
    public function steps(): array
    {
        $stages = ['submit', 'review', 'pay', 'decide', 'issue'];

        if (! $this->application->payments()->exists() && ($this->application->reviewed_at !== null || $this->kind->fee($this->application) === null)) {
            $stages = array_values(array_diff($stages, ['pay']));
        }

        $isEnded = in_array($this->application->status, RegistrationApplication::ENDED, true);
        $reached = array_search($this->reachedStage(), $stages, true);

        return array_map(fn (string $stage, int $index): array => [
            'code' => $this->kind->step($stage),
            'label' => $this->kind->steps()[$this->kind->step($stage)],
            'isCurrent' => ! $isEnded && $index === $reached,
            'isComplete' => $reached === false || $index < $reached,
        ], $stages, array_keys($stages));
    }

    /**
     * Why the application is back with the applicant.
     *
     * @return array{title: string, note: string|null}|null
     */
    public function notice(): ?array
    {
        if ($this->application->status !== RegistrationApplication::STATUS_INCOMPLETE) {
            return null;
        }

        $return = $this->application->events()->whereNotNull('note')->latest('id')->first();

        return $return
            ? ['title' => "Dipulangkan {$return->created_at->format('d/m/Y')}", 'note' => $this->canSeeNotes() ? $return->note : null]
            : null;
    }

    /**
     * What the applicant is asked to pay, and whether it can be done here.
     *
     * @return array{title: string, note: string}|null
     */
    public function paymentNotice(): ?array
    {
        $bill = $this->isApplicant ? RegistrationWorkflow::duePayment($this->application) : null;
        $blockReason = $bill === null ? null : RegistrationWorkflow::blockReason($this->application);

        return match (true) {
            $bill === null => null,
            $blockReason !== null => ['title' => 'Bil ini tidak boleh dibayar', 'note' => $blockReason],
            PaymentLedger::simulationEnabled() => ['title' => "Bayar {$bill->amountLabel()} untuk meneruskan permohonan", 'note' => self::NO_REFUND],
            default => [
                'title' => 'Pembayaran dalam talian belum tersedia',
                'note' => "Bil {$bill->amountLabel()} boleh dilihat di bahagian Bayaran. Permohonan ini menunggu di langkah ini sehingga pembayaran dibuka.",
            ],
        };
    }

    /**
     * @return list<string>
     */
    public function warnings(): array
    {
        if (in_array($this->application->status, RegistrationApplication::ENDED, true)) {
            return [];
        }

        $replaced = LicenseIssuer::replacedBy($this->application);

        if ($this->isApplicant) {
            return match (true) {
                $replaced->isEmpty() => [],
                $this->application->kind === 'NR' => ['APC anda akan dibatalkan apabila RON diluluskan. Anda tidak boleh mengamal selepas itu.'],
                default => $replaced->map(fn (NurseLicense $license): string => "{$this->numberOf($license)} anda akan dibatalkan apabila APC baharu diluluskan.")->values()->all(),
            };
        }

        return array_values(array_filter([
            $this->kind->block($this->application->nurse, $this->application),
            $this->kind->reviewBlock($this->application),
            $this->canOpenFiles && ($this->application->form_data['pernah_tatatertib'] ?? null) === 'ya'
                ? 'Pemohon mengaku pernah dikenakan tindakan tatatertib atau disabitkan kesalahan. Baca butirannya di bahagian Maklumat borang.'
                : null,
            ...$replaced->map(fn (NurseLicense $license): string => "{$this->numberOf($license)} akan dibatalkan apabila permohonan ini diluluskan."),
        ]));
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
        $license = $application->license;

        return array_filter([
            'Status' => $application->statusLabel(),
            'Jururawat' => $application->nurse_name,
            'No. KP' => $this->user->isRole('auditor') && ! $this->isApplicant
                ? AccessScope::maskIc($application->ic_no, $this->user)
                : $application->ic_no,
            'No. Pendaftaran LJM' => $application->ljm_no,
            'Fasiliti' => $application->facility?->name,
            'Kategori jururawat' => $application->apcType?->name,
            ...$this->kind->summary($application),
            'Dihantar' => $application->submitted_at?->format('d/m/Y'),
            "No. {$this->kind->licenseCode()}" => $license?->license_no,
            'Sah' => $license ? "{$license->starts_at->format('d/m/Y')} hingga {$license->expires_at->format('d/m/Y')}" : null,
            'Pendaftar' => $license?->registrar_name,
            'Dibatalkan' => $license?->cancelled_on?->format('d/m/Y'),
            'Alasan' => $license?->cancelled_reason ?? ($this->canSeeNotes() ? $application->outcome_reason : null),
        ], filled(...));
    }

    /**
     * The filled-in form. Questions that did not apply are left out.
     *
     * @return array<string, string>
     */
    public function details(): array
    {
        $answers = $this->application->form_data ?? [];
        $facts = [];

        foreach ($this->kind->fields() as $field => $label) {
            if (filled($answers[$field] ?? null)) {
                $facts[Labels::titleCase($label)] = $this->kind->answer($field, $answers[$field]);
            }
        }

        return $facts;
    }

    /**
     * Every required attachment, and the optional ones that were uploaded.
     *
     * @return list<array{label: string, files: list<array{name: string, url: string}>}>
     */
    public function attachments(): array
    {
        $application = $this->application;
        $uploaded = $application->attachments ?? [];
        $shown = array_filter(
            $this->kind->attachments($application),
            fn (array $attachment, string $name): bool => $attachment['isRequired'] || filled($uploaded[$name] ?? null),
            ARRAY_FILTER_USE_BOTH,
        );

        return array_map(fn (string $name, array $attachment): array => [
            'label' => $attachment['label'],
            'files' => array_map(fn (string $path, int $index): array => [
                'name' => $application->attachment_names[$name][$path] ?? basename($path),
                'url' => route('registration.attachment', [$application, $name, $index]),
            ], $uploaded[$name] ?? [], array_keys($uploaded[$name] ?? [])),
        ], array_keys($shown), $shown);
    }

    public function attachmentsLabel(): string
    {
        $attachments = $this->attachments();
        $complete = count(array_filter($attachments, fn (array $attachment): bool => $attachment['files'] !== []));

        return "Lampiran ({$complete}/".count($attachments).')';
    }

    /**
     * What the reviewer goes by, and what they vouched for once they have.
     *
     * @return array<string, string>
     */
    public function review(): array
    {
        $application = $this->application;
        $statements = $application->review_data['pengesahan'] ?? [];

        return array_filter([
            'Mata CPD' => $this->cpdNote(),
            'Disahkan oleh' => $application->reviewer?->name ?? 'Belum disahkan',
            'Tarikh pengesahan' => $application->reviewed_at?->format('d/m/Y'),
            'Pengesahan' => implode("\n", $statements),
        ], filled(...));
    }

    /**
     * Where the CPD points come from, so the employer knows how many rest on the applicant's word.
     */
    public function cpdNote(): ?string
    {
        $application = $this->application;

        if ($application->kind !== 'NA' || $application->year === null || ! CpdPoints::isRequired($application)) {
            return null;
        }

        [$from, $to] = CpdPoints::window($application->year);

        return sprintf(
            '%d mata dalam sistem + %d mata diisi pemohon, bagi %s hingga %s. Sekurang-kurangnya %d mata diperlukan.',
            CpdPoints::recorded($application->nurse, $application->year),
            (int) ($application->form_data['mata_tambahan'] ?? 0),
            $from->format('d/m/Y'),
            $to->format('d/m/Y'),
            CpdPoints::REQUIRED,
        );
    }

    /**
     * What the registrar is about to put their name to.
     */
    public function approvalNote(): string
    {
        [$startsOn, $expiresOn] = $this->kind->period($this->application, now());
        $code = $this->kind->licenseCode();

        return implode(' ', [
            "{$code} baharu sah {$startsOn->format('d/m/Y')} hingga {$expiresOn->format('d/m/Y')} akan dikeluarkan atas nama anda sebagai Pendaftar.",
            ...LicenseIssuer::replacedBy($this->application)->map(fn (NurseLicense $license): string => "{$this->numberOf($license)} akan dibatalkan."),
        ]);
    }

    /**
     * @return list<array{description: string, number: string, amount: string, status: string, isPaid: bool, isSimulated: bool, linkLabel: string, url: string}>
     */
    public function payments(): array
    {
        return PaymentLedger::rows($this->application, 'registration.payment');
    }

    /**
     * @return list<array{code: string, action: string, note: string|null, actor: string, time: string}>
     */
    public function history(): array
    {
        return $this->application->events()
            ->with('actor')
            ->when($this->isApplicant, fn ($query) => $query->where('is_internal', false))
            ->orderBy('id')
            ->get()
            ->map(fn (RegistrationEvent $event): array => [
                'code' => "BF-JR-PA-{$this->application->kind}-{$event->step}",
                'action' => $event->action,
                'note' => $this->canSeeNotes() ? $event->note : null,
                'actor' => $event->actor?->name ?? 'Sistem',
                'time' => $event->created_at->format('d/m/Y H:i'),
            ])
            ->all();
    }

    /**
     * Notes on a RON may repeat its reason.
     */
    private function canSeeNotes(): bool
    {
        return $this->application->kind !== 'NR' || RegistrationAccess::canSeeReason($this->user, $this->application);
    }

    /**
     * How far the application is, or was when it ended, or null for one that went all the way. One that was returned
     * stays at the review until it is corrected.
     */
    private function reachedStage(): ?string
    {
        $application = $this->application;

        return match ($application->status) {
            RegistrationApplication::STATUS_DRAFT => 'submit',
            RegistrationApplication::STATUS_REVIEW, RegistrationApplication::STATUS_INCOMPLETE => 'review',
            RegistrationApplication::STATUS_PAYMENT => 'pay',
            RegistrationApplication::STATUS_APPROVAL, RegistrationApplication::STATUS_REJECTED => 'decide',
            RegistrationApplication::STATUS_DONE => null,
            default => match (true) {
                $application->reviewed_at === null => 'review',
                $application->payments()->whereNull('paid_at')->exists() => 'pay',
                default => 'decide',
            },
        };
    }

    private function numberOf(NurseLicense $license): string
    {
        return "{$license->licenseType->code} {$license->license_no}";
    }
}
