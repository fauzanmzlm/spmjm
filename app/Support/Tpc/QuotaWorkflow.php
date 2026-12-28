<?php

namespace App\Support\Tpc;

use App\Models\Facility;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\AuditLogger;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Every change of a quota application, from the facility's draft to the letter it receives. The same eight steps
 * (BF-SJ-TPC-NK/RK/AK-01 to 08) serve all three application types.
 */
class QuotaWorkflow
{
    /**
     * The only fields a facility may write; everything else belongs to the workflow.
     *
     * @var list<string>
     */
    private const DRAFT_FIELDS = [
        'form_data', 'requested_count', 'attachments', 'attachment_names',
        'legacy_letter_no', 'legacy_count', 'legacy_expires_on',
        'declaration_name', 'declaration_position', 'declaration_accepted',
    ];

    /**
     * @var list<string>
     */
    private const EDITABLE = [TpcQuotaApplication::STATUS_DRAFT, TpcQuotaApplication::STATUS_INCOMPLETE];

    public static function start(User $user, string $type): TpcQuotaApplication
    {
        abort_unless($user->isRole('fasiliti') && array_key_exists($type, TpcQuotaApplication::TYPES), 403);

        return DB::transaction(function () use ($user, $type): TpcQuotaApplication {
            $facility = Facility::query()->quotaApplicants()->whereKey($user->facility_id)->lockForUpdate()->first();

            self::assertEligible($facility ? QuotaEligibility::blockReason($facility, $type) : QuotaEligibility::NOT_ELIGIBLE);

            $application = TpcQuotaApplication::query()->create([
                'type' => $type,
                'form' => $facility->quotaForm(),
                'facility_id' => $facility->id,
                'created_by' => $user->id,
                'form_data' => self::blankForm($facility),
            ]);

            AuditLogger::log('create', $application, meta: ['kuota' => 'draf', 'jenis' => $type]);

            return $application;
        });
    }

    public static function canEdit(?User $user, TpcQuotaApplication $application): bool
    {
        return in_array($application->status, self::EDITABLE, true) && self::isApplicant($user, $application);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function saveDraft(User $user, TpcQuotaApplication $application, array $data): void
    {
        abort_unless(self::isApplicant($user, $application), 403);

        $data = self::cleanDraft($application, Arr::only($data, self::DRAFT_FIELDS));

        self::transition($application, self::EDITABLE, function (TpcQuotaApplication $current) use ($data): void {
            $current->update($data);
            AuditLogger::log('update', $current, meta: ['kuota' => 'simpan_draf']);
        });
    }

    public static function canDelete(?User $user, TpcQuotaApplication $application): bool
    {
        return $application->status === TpcQuotaApplication::STATUS_DRAFT && self::isApplicant($user, $application);
    }

    /**
     * Discard a draft that was never sent, with its uploads.
     */
    public static function deleteDraft(User $user, TpcQuotaApplication $application): void
    {
        abort_unless(self::isApplicant($user, $application), 403);

        self::transition($application, [TpcQuotaApplication::STATUS_DRAFT], function (TpcQuotaApplication $current): void {
            AuditLogger::log('delete', $current, meta: ['kuota' => 'padam_draf', 'jenis' => $current->type]);
            $current->delete();
        });

        Storage::disk('local')->deleteDirectory($application->storageDirectory());
    }

    /**
     * Step 01, or 04 when correcting an application that was returned. The reference number is given once and kept.
     */
    public static function submit(User $user, TpcQuotaApplication $application): void
    {
        abort_unless(self::isApplicant($user, $application), 403);

        Cache::lock("tpc-kuota-{$application->type}", 10)->block(5, fn () => self::transition(
            $application,
            self::EDITABLE,
            function (TpcQuotaApplication $current) use ($user): void {
                self::assertEligible(QuotaEligibility::blockReason($current->facility, $current->type, except: $current));
                QuotaSubmission::validate($current);

                $isCorrection = $current->status === TpcQuotaApplication::STATUS_INCOMPLETE;

                $current->update([
                    'status' => TpcQuotaApplication::STATUS_REVIEW,
                    'reference_no' => $current->reference_no ?? self::nextReferenceNo($current->type),
                    'base_quota_count' => $current->type === 'AK'
                        ? TpcQuota::currentFor($current->facility_id)?->count ?? $current->legacy_count
                        : null,
                    'submitted_at' => $current->submitted_at ?? now(),
                ]);

                self::record($current, $user, $isCorrection ? '04' : '01', $isCorrection ? 'Permohonan dihantar semula' : 'Permohonan dihantar');
            },
        ));
    }

    private static function isApplicant(?User $user, TpcQuotaApplication $application): bool
    {
        return ($user?->isRole('fasiliti') ?? false) && QuotaAccess::canView($user, $application);
    }

    /**
     * Run one change on a freshly locked copy, so of two people acting at once only the first succeeds.
     *
     * @param  list<string>  $from
     * @param  Closure(TpcQuotaApplication): void  $change
     */
    private static function transition(TpcQuotaApplication $application, array $from, Closure $change): void
    {
        $current = DB::transaction(function () use ($application, $from, $change): TpcQuotaApplication {
            $current = TpcQuotaApplication::query()->lockForUpdate()->find($application->getKey());

            if ($current === null || ! in_array($current->status, $from, true)) {
                throw ValidationException::withMessages(['status' => 'Permohonan ini telah dikemas kini. Muat semula halaman.']);
            }

            $change($current);

            return $current;
        });

        $application->setRawAttributes($current->getAttributes(), sync: true);
        $application->unsetRelations();
    }

    private static function record(
        TpcQuotaApplication $application,
        User $actor,
        string $step,
        string $action,
        ?string $note = null,
        bool $isInternal = false,
    ): void {
        $application->events()->create([
            'step' => $step,
            'action' => $action,
            'note' => $note,
            'is_internal' => $isInternal,
            'actor_id' => $actor->id,
        ]);

        AuditLogger::log('update', $application, meta: ['kuota' => $action, 'langkah' => $step, 'rujukan' => $application->reference_no]);
    }

    private static function assertEligible(?string $blockReason): void
    {
        if ($blockReason !== null) {
            throw ValidationException::withMessages(['kelayakan' => $blockReason]);
        }
    }

    /**
     * Next number of the type and year. Callers hold the type's lock, so two submissions never share a number.
     */
    private static function nextReferenceNo(string $type): string
    {
        $prefix = "TPC-{$type}-".now()->year.'-';

        $last = TpcQuotaApplication::query()
            ->where('reference_no', 'like', $prefix.'%')
            ->orderByRaw('LENGTH(reference_no) DESC')
            ->orderByDesc('reference_no')
            ->value('reference_no');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<string, mixed>
     */
    private static function blankForm(Facility $facility): array
    {
        $formData = ['nama' => $facility->name];

        if ($facility->quotaForm() === 'GLO-1') {
            $formData['disiplin'] = array_map(fn (string $code): array => [
                'kod' => $code,
                ...array_fill_keys(array_keys(QuotaFormCatalog::DISCIPLINE_COLUMNS), null),
            ], array_keys(QuotaFormCatalog::DISCIPLINES));
        }

        return $formData;
    }

    /**
     * Drafts may be incomplete, but what is saved must fit the columns and only point at the application's own files.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function cleanDraft(TpcQuotaApplication $application, array $data): array
    {
        Validator::make($data, [
            'form_data' => ['nullable', 'array'],
            'requested_count' => ['nullable', 'integer', 'between:0,'.QuotaSubmission::MAX_COUNT],
            'attachments' => ['nullable', 'array'],
            'attachment_names' => ['nullable', 'array'],
            'legacy_letter_no' => ['nullable', 'string', 'max:255'],
            'legacy_count' => ['nullable', 'integer', 'between:0,'.QuotaSubmission::MAX_COUNT],
            'legacy_expires_on' => ['nullable', 'date'],
            'declaration_name' => ['nullable', 'string', 'max:255'],
            'declaration_position' => ['nullable', 'string', 'max:255'],
            'declaration_accepted' => ['nullable', 'boolean'],
        ])->validate();

        if (isset($data['form_data'])) {
            $data['form_data'] = array_map(
                fn (mixed $value): mixed => is_array($value) ? array_values($value) : $value,
                $data['form_data'],
            );
        }

        if (isset($data['attachments'])) {
            $data['attachments'] = self::ownAttachments($application, $data['attachments']);
        }

        if (array_key_exists('declaration_accepted', $data)) {
            $data['declaration_accepted'] = (bool) $data['declaration_accepted'];
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $attachments
     * @return array<string, list<string>>
     */
    private static function ownAttachments(TpcQuotaApplication $application, array $attachments): array
    {
        $attachments = array_filter(array_map(fn (mixed $paths): array => array_values(Arr::wrap($paths)), $attachments));

        foreach ($attachments as $kind => $paths) {
            foreach ($paths as $path) {
                $isOwn = array_key_exists($kind, QuotaFormCatalog::ATTACHMENTS)
                    && is_string($path)
                    && str_starts_with($path, $application->storageDirectory().'/')
                    && ! str_contains($path, '..');

                if (! $isOwn) {
                    throw ValidationException::withMessages(["attachments.{$kind}" => 'Fail ini bukan milik permohonan ini. Muat naik semula.']);
                }
            }
        }

        return $attachments;
    }
}
