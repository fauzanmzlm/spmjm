<?php

namespace App\Support\Tpc;

use App\Models\Facility;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\PaymentLedger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Every change of a certificate application, from the facility's draft to the printed card. The same eight steps
 * (BF-SJ-TPC-NT/RT-01 to 08) serve new certificates and renewals.
 */
class CertificateWorkflow
{
    /**
     * The only fields a facility may write; everything else belongs to the workflow.
     *
     * @var list<string>
     */
    public const DRAFT_FIELDS = [
        'form_data', 'xpats_ref', 'attachments', 'attachment_names',
        'legacy_tpc_no', 'legacy_expires_on', 'legacy_first_certified_on',
        'declaration_name', 'declaration_position', 'declaration_accepted',
    ];

    /**
     * @var list<string>
     */
    private const EDITABLE = [TpcCertificateApplication::STATUS_DRAFT, TpcCertificateApplication::STATUS_INCOMPLETE];

    /**
     * Nothing has been paid for yet, so the facility may still withdraw the application.
     *
     * @var list<string>
     */
    private const DELETABLE = [TpcCertificateApplication::STATUS_DRAFT, TpcCertificateApplication::STATUS_PROCESSING_FEE];

    /**
     * Start an application, or open the draft that already renews this nurse. A renewal without a nurse is for a
     * certificate issued before this system existed.
     */
    public static function start(User $user, string $type, ?TpcNurse $nurse = null): TpcCertificateApplication
    {
        abort_unless($user->isRole('fasiliti') && array_key_exists($type, TpcCertificateApplication::TYPES), 403);

        return DB::transaction(function () use ($user, $type, $nurse): TpcCertificateApplication {
            $facility = Facility::query()->quotaApplicants()->whereKey($user->facility_id)->lockForUpdate()->first();

            self::assertEligible(CertificateEligibility::facilityBlock($facility, $type));

            if ($nurse !== null) {
                self::assertEligible($type === 'RT' ? CertificateEligibility::renewalBlock($facility, $nurse) : CertificateEligibility::NOT_ELIGIBLE);

                $draft = $facility->certificateApplications()
                    ->whereBelongsTo($nurse, 'nurse')
                    ->where('status', TpcCertificateApplication::STATUS_DRAFT)
                    ->first();

                if ($draft !== null) {
                    return $draft;
                }
            }

            $application = TpcCertificateApplication::query()->create([
                'type' => $type,
                'quota_form' => $facility->quotaForm(),
                'facility_id' => $facility->id,
                'tpc_nurse_id' => $nurse?->id,
                'nurse_name' => $nurse?->name,
                'passport_no' => $nurse?->passport_no,
                'nationality' => $nurse?->nationality,
                'created_by' => $user->id,
                'form_data' => $nurse ? self::formFromRecord($nurse) : [],
            ]);

            AuditLogger::log('create', $application, meta: ['tpc' => 'draf', 'jenis' => $type]);

            return $application;
        });
    }

    public static function canEdit(?User $user, TpcCertificateApplication $application): bool
    {
        return in_array($application->status, self::EDITABLE, true) && self::isApplicant($user, $application);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function saveDraft(User $user, TpcCertificateApplication $application, array $data): void
    {
        abort_unless(self::isApplicant($user, $application), 403);

        $data = self::cleanDraft($application, Arr::only($data, self::DRAFT_FIELDS));

        Transition::run($application, self::EDITABLE, function (TpcCertificateApplication $current) use ($data): void {
            $current->update($data);
            AuditLogger::log('update', $current, meta: ['tpc' => 'simpan_draf']);
        });
    }

    public static function canReopen(?User $user, TpcCertificateApplication $application): bool
    {
        return $application->status === TpcCertificateApplication::STATUS_PROCESSING_FEE && self::isApplicant($user, $application);
    }

    /**
     * Correct the form before anything is paid. The reference number and the unpaid bill are kept.
     */
    public static function reopen(User $user, TpcCertificateApplication $application): void
    {
        abort_unless(self::isApplicant($user, $application), 403);

        Transition::run($application, [TpcCertificateApplication::STATUS_PROCESSING_FEE], function (TpcCertificateApplication $current) use ($user): void {
            $current->update(['status' => TpcCertificateApplication::STATUS_DRAFT, 'declaration_accepted' => false]);
            self::record($current, $user, '01', 'Borang dibuka semula sebelum bayaran');
        });
    }

    public static function canDelete(?User $user, TpcCertificateApplication $application): bool
    {
        return in_array($application->status, self::DELETABLE, true) && self::isApplicant($user, $application);
    }

    /**
     * Discard an application that was never paid for, with its bill and its uploads.
     */
    public static function deleteDraft(User $user, TpcCertificateApplication $application): void
    {
        abort_unless(self::isApplicant($user, $application), 403);

        Transition::run($application, self::DELETABLE, function (TpcCertificateApplication $current): void {
            AuditLogger::log('delete', $current, meta: ['tpc' => 'padam_draf', 'jenis' => $current->type, 'rujukan' => $current->reference_no]);
            $current->payments()->delete();
            $current->delete();
        });

        Storage::disk('local')->deleteDirectory($application->storageDirectory());
    }

    /**
     * Step 01. A new application waits for the RM50 fee; a corrected one goes straight back to the review. One lock for
     * all facilities, so the last place and the same passport cannot be taken twice at once.
     */
    public static function submit(User $user, TpcCertificateApplication $application): void
    {
        abort_unless(self::isApplicant($user, $application), 403);

        $isCorrection = false;

        Cache::lock('tpc-sijil-hantar', 10)->block(5, fn () => Transition::run(
            $application,
            self::EDITABLE,
            function (TpcCertificateApplication $current) use ($user, &$isCorrection): void {
                CertificateSubmission::validate($current);
                self::assertEligible(CertificateEligibility::submissionBlock($current));

                $isCorrection = $current->status === TpcCertificateApplication::STATUS_INCOMPLETE;

                $current->update([
                    'status' => $isCorrection ? TpcCertificateApplication::STATUS_REVIEW : TpcCertificateApplication::STATUS_PROCESSING_FEE,
                    'reference_no' => $current->reference_no
                        ?? RunningNumber::next('tpc_certificate_applications', 'reference_no', "TPC-{$current->type}-".now()->year.'-'),
                    'submitted_at' => $current->submitted_at ?? now(),
                ]);

                if (! $isCorrection) {
                    PaymentLedger::open($current, 'TPC-PROSES');
                }

                self::record($current, $user, '01', $isCorrection ? 'Permohonan dihantar semula' : 'Permohonan dihantar');
            },
        ));

        if ($isCorrection) {
            CertificateNotifier::readyForReview($application);
        }
    }

    private static function isApplicant(?User $user, TpcCertificateApplication $application): bool
    {
        return ($user?->isRole('fasiliti') ?? false) && CertificateAccess::canView($user, $application);
    }

    private static function record(
        TpcCertificateApplication $application,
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

        AuditLogger::log('update', $application, meta: ['tpc' => $action, 'langkah' => $step, 'rujukan' => $application->reference_no]);
    }

    private static function assertEligible(?string $blockReason): void
    {
        if ($blockReason !== null) {
            throw ValidationException::withMessages(['kelayakan' => $blockReason]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function formFromRecord(TpcNurse $nurse): array
    {
        return [
            'nama' => $nurse->name,
            'pasport' => $nurse->passport_no,
            'warganegara' => $nurse->nationality,
            'jantina' => $nurse->gender,
            'tarikh_lahir' => $nurse->birth_date?->toDateString(),
            'alamat_surat' => $nurse->mailing_address,
            'telefon' => $nurse->phone,
            'emel' => $nurse->email,
        ];
    }

    /**
     * Drafts may be incomplete, but what is saved must fit the columns and only point at the application's own files.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function cleanDraft(TpcCertificateApplication $application, array $data): array
    {
        Validator::make($data, [
            'form_data' => ['nullable', 'array'],
            'form_data.*' => ['nullable', 'max:1000'],
            'form_data.nama' => ['nullable', 'string', 'max:255'],
            'form_data.pasport' => ['nullable', 'string', 'max:30'],
            'form_data.warganegara' => ['nullable', 'string', 'max:100'],
            'xpats_ref' => ['nullable', 'string', 'max:255'],
            'attachments' => ['nullable', 'array'],
            'attachment_names' => ['nullable', 'array'],
            'legacy_tpc_no' => ['nullable', 'string', 'max:20'],
            'legacy_expires_on' => ['nullable', 'date'],
            'legacy_first_certified_on' => ['nullable', 'date'],
            'declaration_name' => ['nullable', 'string', 'max:255'],
            'declaration_position' => ['nullable', 'string', 'max:255'],
            'declaration_accepted' => ['nullable', 'boolean'],
        ], ['max' => 'Isi tidak boleh melebihi :max aksara.'])->validate();

        if (isset($data['form_data'])) {
            $data = [...$data, ...self::cleanForm($application, $data['form_data'])];
        }

        if (isset($data['attachments'])) {
            $data['attachments'] = AttachmentPaths::own($application->storageDirectory(), $data['attachments'], [
                ...CertificateFormCatalog::requiredAttachments($application),
                ...CertificateFormCatalog::optionalAttachments($application),
            ]);
        }

        if (filled($data['legacy_tpc_no'] ?? null)) {
            $data['legacy_tpc_no'] = mb_strtoupper((string) preg_replace('/\s+/', '', $data['legacy_tpc_no']));
        }

        if (array_key_exists('declaration_accepted', $data)) {
            $data['declaration_accepted'] = (bool) $data['declaration_accepted'];
        }

        return $data;
    }

    /**
     * The form's own fields, with the person they are about copied to the columns that searches and checks rely on.
     *
     * @param  array<string, mixed>  $formData
     * @return array<string, mixed>
     */
    private static function cleanForm(TpcCertificateApplication $application, array $formData): array
    {
        $formData = array_filter(Arr::only($formData, CertificateFormCatalog::fieldsFor($application->type)), fn (mixed $value): bool => ! is_array($value));

        if ($application->nurse !== null) {
            $formData = [...$formData, ...Arr::only(self::formFromRecord($application->nurse), CertificateFormCatalog::IDENTITY_FIELDS)];
        }

        if (filled($formData['pasport'] ?? null)) {
            $formData['pasport'] = TpcNurse::passport($formData['pasport']);
        }

        return [
            'form_data' => $formData,
            'nurse_name' => $formData['nama'] ?? null,
            'passport_no' => $formData['pasport'] ?? null,
            'nationality' => $formData['warganegara'] ?? null,
        ];
    }
}
