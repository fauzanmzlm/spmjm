<?php

namespace App\Support\Tpc;

use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\TpcQuotaEvent;
use App\Models\User;
use App\Support\AccessScope;
use App\Support\Labels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * What the detail page shows of a quota application, reduced to what this user may know. The facility gets neither the
 * internal steps nor the decision until its letter has been sent.
 */
readonly class QuotaPresenter
{
    /**
     * @var array<string, string>
     */
    private const STEPS = [
        '01' => 'Hantar permohonan',
        '02' => 'Semakan Unit TPC',
        '05' => 'Jana surat',
        '06' => 'Keputusan Pendaftar',
        '07' => 'Hantar surat',
        '08' => 'Terima surat',
    ];

    private bool $isFacility;

    public function __construct(
        private TpcQuotaApplication $application,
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

        return array_map(fn (string $code): array => [
            'code' => $code,
            'label' => self::STEPS[$code],
            'isCurrent' => $code === $current,
            'isComplete' => $current === null || $code < $current,
        ], array_keys(self::STEPS));
    }

    /**
     * Why the application is back with the facility, or the letter back with the TPC unit.
     *
     * @return array{title: string, note: string|null}|null
     */
    public function notice(): ?array
    {
        $return = $this->application->lastReturn();

        if ($return) {
            return ['title' => "Dipulangkan {$return->created_at->format('d/m/Y')}", 'note' => $return->note];
        }

        if ($this->isFacility || $this->application->status !== TpcQuotaApplication::STATUS_REVIEW) {
            return null;
        }

        $latest = $this->application->events()->latest('id')->first();

        return $latest?->step === '06'
            ? ['title' => "Surat dikembalikan oleh Pendaftar {$latest->created_at->format('d/m/Y')}", 'note' => $latest->note]
            : null;
    }

    public function ratio(): QuotaRatio
    {
        return QuotaRatio::for($this->application, $this->visibleApprovedCount());
    }

    /**
     * @return list<string>
     */
    public function mismatches(): array
    {
        return $this->isFacility ? [] : QuotaRatio::mismatches($this->application);
    }

    public function statusColor(): string
    {
        return $this->application->statusColorFor($this->user);
    }

    /**
     * @return array<string, string>
     */
    public function summary(): array
    {
        $application = $this->application;
        $canSeeDecision = QuotaAccess::canSeeDecision($this->user, $application);
        $approvedCount = $this->visibleApprovedCount();

        return array_filter([
            'Status' => $application->statusLabelFor($this->user),
            'Dipohon' => $application->requested_count ? "{$application->requested_count} orang" : null,
            'Bilangan diluluskan' => $approvedCount ? "{$approvedCount} orang" : null,
            'Dihantar' => $application->submitted_at?->format('d/m/Y'),
            'Keputusan' => $canSeeDecision ? ($application->isApproved() ? 'Diluluskan' : 'Tidak diluluskan') : null,
            'Tarikh keputusan' => $canSeeDecision ? $application->decided_at?->format('d/m/Y') : null,
            'Pendaftar' => $canSeeDecision ? $application->registrar_name : null,
            'Alasan' => $canSeeDecision ? $application->decision_reason : null,
        ], filled(...));
    }

    /**
     * The quota that a renewal or addition builds on: the one on record, or the older one the facility declared.
     *
     * @return array{letterNo: string, description: string, letterUrl: string|null, isDeclared: bool}|null
     */
    public function previousQuota(): ?array
    {
        $application = $this->application;

        if ($application->type === 'NK') {
            return null;
        }

        $quota = $this->quotaOnRecord();

        if ($quota) {
            $count = $application->type === 'AK' ? $application->base_quota_count ?? $quota->count : $quota->count;

            return [
                'letterNo' => $quota->letter_no,
                'description' => "{$count} orang · sah hingga {$quota->expires_on->format('d/m/Y')}",
                'letterUrl' => $this->letterUrlOf($quota),
                'isDeclared' => false,
            ];
        }

        return [
            'letterNo' => $application->legacy_letter_no ?: '-',
            'description' => (int) $application->legacy_count.' orang · sah hingga '.($application->legacy_expires_on?->format('d/m/Y') ?? '-'),
            'letterUrl' => null,
            'isDeclared' => true,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function details(): array
    {
        $details = [];

        foreach (QuotaFormCatalog::DETAILS[$this->application->form] as $field => $label) {
            $value = $this->application->form_data[$field] ?? null;
            $details[Labels::titleCase($label)] = $field === 'lesen_tarikh' ? $this->date($value) : $this->text($value);
        }

        return $details;
    }

    /**
     * The form's lists. Teachers have too many details for a table, so each is shown as a card of their own.
     *
     * @return list<array{title: string, isCards: bool, columns: list<string>, rows: list<list<string>>, totals: list<string>}>
     */
    public function lists(): array
    {
        $lists = $this->application->form === 'GLO-2'
            ? [...array_map(fn (): array => QuotaFormCatalog::TEACHER_COLUMNS, QuotaFormCatalog::TEACHER_LISTS), 'bukan_kejururawatan' => QuotaFormCatalog::OTHER_TEACHER_COLUMNS]
            : ['disiplin' => ['kod' => 'Disiplin', ...QuotaFormCatalog::DISCIPLINE_COLUMNS], 'senarai_asing' => QuotaFormCatalog::FOREIGN_NURSE_COLUMNS];

        $titles = [
            ...QuotaFormCatalog::TEACHER_LISTS,
            'bukan_kejururawatan' => 'Pengajar bukan kejururawatan',
            'disiplin' => 'Taburan mengikut disiplin',
            'senarai_asing' => 'Senarai jururawat asing',
        ];

        return array_map(fn (string $list, array $columns): array => [
            'title' => Labels::titleCase($titles[$list]).($list === 'disiplin' ? '' : ' ('.count($this->application->form_data[$list] ?? []).')'),
            'isCards' => array_key_exists($list, QuotaFormCatalog::TEACHER_LISTS),
            'columns' => array_values($columns),
            'rows' => array_map(
                fn (array $row): array => array_map(fn (string $column): string => $this->cell($column, $row[$column] ?? null), array_keys($columns)),
                array_values($this->application->form_data[$list] ?? []),
            ),
            'totals' => $list === 'disiplin' ? $this->disciplineTotals() : [],
        ], array_keys($lists), $lists);
    }

    /**
     * @return list<array{label: string, files: list<array{name: string, url: string}>}>
     */
    public function attachments(): array
    {
        $application = $this->application;
        $previous = $this->previousQuota();
        $kinds = QuotaFormCatalog::requiredAttachments($application->form, $application->type, $previous['isDeclared'] ?? false);

        return array_map(fn (string $kind): array => [
            'label' => QuotaFormCatalog::ATTACHMENTS[$kind],
            'files' => array_map(fn (string $path, int $index): array => [
                'name' => $application->attachment_names[$kind][$path] ?? basename($path),
                'url' => route('tpc.quota.attachment', [$application, $kind, $index]),
            ], $application->attachments[$kind] ?? [], array_keys($application->attachments[$kind] ?? [])),
        ], $kinds);
    }

    /**
     * Who declared the form to be true. A corrected application is declared again, so the date is that of the last time.
     *
     * @return array<string, string>
     */
    public function declaration(): array
    {
        $application = $this->application;
        $declaredAt = $application->events()->whereIn('step', ['01', '04'])->latest('id')->first()?->created_at ?? $application->submitted_at;

        return [
            'Nama' => $this->text($application->declaration_name),
            'Jawatan' => $this->text($application->declaration_position),
            'Tarikh' => $declaredAt?->format('d/m/Y') ?? '-',
        ];
    }

    public function attachmentsLabel(): string
    {
        $attachments = $this->attachments();
        $complete = count(array_filter($attachments, fn (array $attachment): bool => $attachment['files'] !== []));

        return "Lampiran ({$complete}/".count($attachments).')';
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
            ->map(fn (TpcQuotaEvent $event): array => [
                'code' => "BF-SJ-TPC-{$this->application->type}-{$event->step}",
                'action' => $event->action,
                'note' => $event->note,
                'actor' => $event->actor?->name ?? '-',
                'time' => $event->created_at->format('d/m/Y H:i'),
            ])
            ->all();
    }

    /**
     * @return list<string>
     */
    private function disciplineTotals(): array
    {
        $rows = $this->application->form_data['disiplin'] ?? [];

        return $rows === [] ? [] : ['Jumlah', ...array_map(
            fn (string $column): string => (string) array_sum(array_map(fn (mixed $count): int => (int) $count, array_column($rows, $column))),
            array_keys(QuotaFormCatalog::DISCIPLINE_COLUMNS),
        )];
    }

    /**
     * The count the TPC unit proposed or the registrar approved, which the facility learns from its letter.
     */
    private function visibleApprovedCount(): ?int
    {
        return ! $this->isFacility || QuotaAccess::canSeeDecision($this->user, $this->application)
            ? $this->application->approved_count
            : null;
    }

    /**
     * An application that was returned stays at the review step until the facility has corrected it.
     */
    private function currentStep(): ?string
    {
        return match ($this->application->status) {
            TpcQuotaApplication::STATUS_DRAFT => '01',
            TpcQuotaApplication::STATUS_REVIEW, TpcQuotaApplication::STATUS_INCOMPLETE => '02',
            TpcQuotaApplication::STATUS_APPROVAL => '06',
            TpcQuotaApplication::STATUS_DECIDED => $this->isFacility ? '06' : '07',
            default => $this->application->received_at ? null : '08',
        };
    }

    /**
     * Quotas granted by this application or a later one are left out, so an old application keeps showing the quota it
     * was based on.
     */
    private function quotaOnRecord(): ?TpcQuota
    {
        $application = $this->application;

        $quotas = TpcQuota::query()
            ->where('facility_id', $application->facility_id)
            ->where(fn (Builder $earlier): Builder => $earlier
                ->whereNull('tpc_quota_application_id')
                ->orWhere('tpc_quota_application_id', '<', $application->id))
            ->orderByDesc('expires_on')
            ->get();

        $onDate = ($application->decided_at ?? now())->copy()->startOfDay();
        $running = $quotas->first(fn (TpcQuota $quota): bool => $quota->starts_on?->lessThanOrEqualTo($onDate) !== false
            && $quota->expires_on->greaterThanOrEqualTo($onDate));

        return ($application->type === 'AK' ? $running : null) ?? $quotas->first();
    }

    private function letterUrlOf(TpcQuota $quota): ?string
    {
        $source = $quota->application;

        return match (true) {
            $source === null => filled($quota->letter_path) ? route('tpc.quota.legacy-letter', $quota) : null,
            $quota->is_legacy => isset($source->attachments['surat_terdahulu'][0])
                ? route('tpc.quota.attachment', [$source, 'surat_terdahulu', 0])
                : null,
            default => filled($source->letter_path) ? route('tpc.quota.letter', $source) : null,
        };
    }

    private function cell(string $column, mixed $value): string
    {
        return match (true) {
            $column === 'kod' => QuotaFormCatalog::DISCIPLINES[$value] ?? '-',
            $column === 'tarikh_lulus' => $this->date($value),
            $column === 'tm_jenis' => QuotaFormCatalog::TEACHING_METHODOLOGIES[$value] ?? '-',
            in_array($column, ['no_kp', 'pasport'], true) && $this->user->isRole('auditor') => AccessScope::maskIc($value, $this->user),
            default => $this->text($value),
        };
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) && filled($value) ? (string) $value : '-';
    }

    private function date(mixed $value): string
    {
        return filled($value) ? Carbon::parse($value)->format('d/m/Y') : '-';
    }
}
