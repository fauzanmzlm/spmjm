<?php

namespace App\Support\Tpc;

use App\Models\Facility;
use App\Models\Payment;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\PaymentLedger;
use App\Support\Workflow\AttachmentPaths;
use App\Support\Workflow\RunningNumber;
use App\Support\Workflow\Transition;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
     * Where the TPC unit may still send an application back for correction.
     *
     * @var list<string>
     */
    private const RETURNABLE = [
        TpcCertificateApplication::STATUS_REVIEW,
        TpcCertificateApplication::STATUS_CERTIFICATE_FEE,
        TpcCertificateApplication::STATUS_GENERATION,
    ];

    /**
     * The fee an application is waiting for, by status.
     *
     * @var array<string, string>
     */
    private const FEES = [
        TpcCertificateApplication::STATUS_PROCESSING_FEE => 'TPC-PROSES',
        TpcCertificateApplication::STATUS_CERTIFICATE_FEE => 'TPC-SIJIL',
    ];

    /**
     * Where the TPC unit may close an application that nobody is taking further. An unpaid one keeps the nurse from
     * being applied for elsewhere just as well.
     *
     * @var list<string>
     */
    private const CLOSABLE = [
        TpcCertificateApplication::STATUS_PROCESSING_FEE,
        TpcCertificateApplication::STATUS_REVIEW,
        TpcCertificateApplication::STATUS_INCOMPLETE,
        TpcCertificateApplication::STATUS_CERTIFICATE_FEE,
        TpcCertificateApplication::STATUS_GENERATION,
    ];

    /**
     * The step at which an application stops when it is closed.
     *
     * @var array<string, string>
     */
    private const STEPS = [
        TpcCertificateApplication::STATUS_PROCESSING_FEE => '02',
        TpcCertificateApplication::STATUS_REVIEW => '04',
        TpcCertificateApplication::STATUS_INCOMPLETE => '04',
        TpcCertificateApplication::STATUS_CERTIFICATE_FEE => '05',
        TpcCertificateApplication::STATUS_GENERATION => '06',
        TpcCertificateApplication::STATUS_APPROVAL => '07',
    ];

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
                'form_data' => $nurse ? self::prefilledForm($nurse, $facility) : [],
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

        Cache::lock('tpc-sijil-hantar', 10)->block(5, fn () => Transition::run(
            $application,
            self::EDITABLE,
            function (TpcCertificateApplication $current) use ($user): void {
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

        if ($application->status === TpcCertificateApplication::STATUS_REVIEW) {
            CertificateNotifier::readyForReview($application);
        }
    }

    /**
     * The bill the application is waiting for, or null when nothing is due.
     */
    public static function duePayment(TpcCertificateApplication $application): ?Payment
    {
        $code = self::FEES[$application->status] ?? null;

        return $code ? $application->payments()->where('code', $code)->first() : null;
    }

    public static function canPay(?User $user, TpcCertificateApplication $application): bool
    {
        return isset(self::FEES[$application->status]) && self::isApplicant($user, $application);
    }

    /**
     * Steps 02 and 03 for the processing fee, step 05 for the certificate fee. The code is the fee the payer saw, so a
     * page left open on the first bill can never pay the second.
     */
    public static function confirmPayment(User $user, TpcCertificateApplication $application, string $code, string $channel): void
    {
        abort_unless(self::isApplicant($user, $application), 403);

        Transition::run($application, self::statusesDue($code), function (TpcCertificateApplication $current) use ($user, $code, $channel): void {
            $placementBlock = $code === 'TPC-SIJIL' ? CertificateEligibility::placementBlock($current) : null;
            self::assertEligible($placementBlock ? "{$placementBlock} Minta Unit TPC memulangkan permohonan ini." : null);

            $payment = $current->payments()->where('code', $code)->sole();
            PaymentLedger::settle($payment, $user, $channel);

            if ($code === 'TPC-PROSES') {
                $current->update(['status' => TpcCertificateApplication::STATUS_REVIEW]);
                self::record($current, $user, '02', "Bayaran {$payment->amountLabel()} diterima");
                self::record($current, $user, '03', "Resit {$payment->receipt_no} dilampirkan");

                return;
            }

            $current->update(['status' => TpcCertificateApplication::STATUS_GENERATION]);
            self::record($current, $user, '05', "Bayaran {$payment->amountLabel()} diterima");
        });

        $code === 'TPC-PROSES' ? CertificateNotifier::readyForReview($application) : CertificateNotifier::readyToGenerate($application);
    }

    public static function failPayment(User $user, TpcCertificateApplication $application, string $code): void
    {
        abort_unless(self::isApplicant($user, $application), 403);

        Transition::run($application, self::statusesDue($code), function (TpcCertificateApplication $current) use ($user, $code): void {
            $payment = $current->payments()->where('code', $code)->sole();
            PaymentLedger::fail($payment);
            self::record($current, $user, $code === 'TPC-PROSES' ? '02' : '05', "Bayaran {$payment->amountLabel()} tidak berjaya");
        });
    }

    /**
     * Only new applications need confirmation from the home board and an examination result.
     */
    public static function canReview(?User $user, TpcCertificateApplication $application): bool
    {
        return $application->needsReview() && self::isTurnOf($user, 'unit_tpc', $application, TpcCertificateApplication::STATUS_REVIEW);
    }

    /**
     * Record what has been received so far, and for whom. It may be incomplete until the application is marked as
     * complete.
     *
     * @param  array<string, mixed>  $data
     */
    public static function saveReview(User $user, TpcCertificateApplication $application, array $data): void
    {
        self::assertRole($user, 'unit_tpc');

        $data = self::cleanReview($application, Arr::only($data, ['review_data', 'review_attachments', 'review_attachment_names']));

        Transition::run($application, [TpcCertificateApplication::STATUS_REVIEW], function (TpcCertificateApplication $current) use ($data): void {
            $checks = $data['review_data'] ?? $current->review_data ?? [];
            $current->update([...$data, 'review_data' => [...$checks, 'identity' => CertificateIdentity::of($current)]]);
            AuditLogger::log('update', $current, meta: ['tpc' => 'rekod_semakan', 'rujukan' => $current->reference_no]);
        });
    }

    public static function canReturnIncomplete(?User $user, TpcCertificateApplication $application): bool
    {
        return self::isTurnOf($user, 'unit_tpc', $application, ...self::RETURNABLE);
    }

    /**
     * Step 04. The facility has to declare the corrected application again, but pays nothing twice.
     */
    public static function returnIncomplete(User $user, TpcCertificateApplication $application, string $reason): void
    {
        self::assertRole($user, 'unit_tpc');
        $reason = Transition::reason($reason);

        Transition::run($application, self::RETURNABLE, function (TpcCertificateApplication $current) use ($user, $reason): void {
            $current->update(['status' => TpcCertificateApplication::STATUS_INCOMPLETE, 'declaration_accepted' => false]);
            self::record($current, $user, '04', 'Permohonan tidak lengkap', $reason);
        });

        CertificateNotifier::returnedIncomplete($application, $reason);
    }

    public static function canComplete(?User $user, TpcCertificateApplication $application): bool
    {
        return self::isTurnOf($user, 'unit_tpc', $application, TpcCertificateApplication::STATUS_REVIEW);
    }

    /**
     * Step 04. The certificate fee falls due, unless it was already paid before a correction.
     */
    public static function complete(User $user, TpcCertificateApplication $application): void
    {
        self::assertRole($user, 'unit_tpc');

        $bill = null;

        Transition::run($application, [TpcCertificateApplication::STATUS_REVIEW], function (TpcCertificateApplication $current) use ($user, &$bill): void {
            if ($current->needsReview()) {
                CertificateSubmission::validateReview($current);
            }

            self::assertEligible(CertificateEligibility::placementBlock($current));

            $bill = PaymentLedger::open($current, 'TPC-SIJIL');

            $current->update([
                'status' => $bill->isPaid() ? TpcCertificateApplication::STATUS_GENERATION : TpcCertificateApplication::STATUS_CERTIFICATE_FEE,
            ]);
            self::record($current, $user, '04', 'Permohonan lengkap');
        });

        if (! $bill->isPaid()) {
            CertificateNotifier::certificateFeeDue($application, $bill);
        }
    }

    public static function canClose(?User $user, TpcCertificateApplication $application): bool
    {
        return self::isTurnOf($user, 'unit_tpc', $application, ...self::CLOSABLE);
    }

    /**
     * End an application that will not be completed, so it no longer holds a place in the quota or keeps the nurse from
     * being applied for elsewhere.
     */
    public static function close(User $user, TpcCertificateApplication $application, string $reason): void
    {
        self::assertRole($user, 'unit_tpc');
        $reason = Transition::reason($reason);

        Transition::run($application, self::CLOSABLE, fn (TpcCertificateApplication $current) => self::end($current, $user, $reason));

        CertificateNotifier::closed($application, $reason);
    }

    /**
     * A cancelled certificate cannot be renewed, so its running renewal ends with it. Part of the cancellation, and
     * only ever called from there.
     */
    public static function closeRenewalsOf(User $user, TpcCertificate $certificate, string $reason): void
    {
        $renewals = TpcCertificateApplication::query()
            ->running()
            ->where('tpc_nurse_id', $certificate->tpc_nurse_id)
            ->where('facility_id', $certificate->facility_id)
            ->get();

        foreach ($renewals as $renewal) {
            Transition::run(
                $renewal,
                array_keys(self::STEPS),
                fn (TpcCertificateApplication $current) => self::end($current, $user, "Sijil dibatalkan: {$reason}"),
            );
        }
    }

    private static function end(TpcCertificateApplication $application, User $user, string $reason): void
    {
        $step = self::STEPS[$application->status];

        $application->update(['status' => TpcCertificateApplication::STATUS_CLOSED, 'outcome_reason' => $reason]);
        self::record($application, $user, $step, 'Permohonan ditutup', $reason);
    }

    public static function canGenerate(?User $user, TpcCertificateApplication $application): bool
    {
        return self::isTurnOf($user, 'unit_tpc', $application, TpcCertificateApplication::STATUS_GENERATION);
    }

    /**
     * Step 06. Card and letter stay drafts, without a new number, until the registrar approves them.
     */
    public static function generate(User $user, TpcCertificateApplication $application): void
    {
        self::assertRole($user, 'unit_tpc');

        Transition::run($application, [TpcCertificateApplication::STATUS_GENERATION], function (TpcCertificateApplication $current) use ($user): void {
            self::assertEligible(CertificateEligibility::submissionBlock($current));
            $current->update(['status' => TpcCertificateApplication::STATUS_APPROVAL]);
            self::record($current, $user, '06', 'Sijil dijana untuk pengesahan');
        });

        CertificateNotifier::readyForApproval($application);
    }

    public static function canApprove(?User $user, TpcCertificateApplication $application): bool
    {
        return self::isTurnOf($user, 'pendaftar', $application, TpcCertificateApplication::STATUS_APPROVAL);
    }

    /**
     * Step 07. The nurse goes on record, gets a number if they have none, and the final card and letter are frozen: all
     * of it or nothing. The lock is taken before the transaction, so every approval sees the numbers given out before.
     */
    public static function approve(User $user, TpcCertificateApplication $application): void
    {
        self::assertRole($user, 'pendaftar');

        Cache::lock('tpc-no', 30)->block(10, fn () => Transition::run(
            $application,
            [TpcCertificateApplication::STATUS_APPROVAL],
            function (TpcCertificateApplication $current) use ($user): void {
                self::assertEligible(CertificateEligibility::nurseBlock($current));

                [$startsOn, $expiresOn] = CertificatePeriod::for($current, now());
                $nurse = self::putOnRecord($current, $startsOn);

                $certificate = $current->certificate()->create([
                    'tpc_nurse_id' => $nurse->id,
                    'facility_id' => $current->facility_id,
                    'tpc_no' => $nurse->tpc_no,
                    'starts_on' => $startsOn,
                    'expires_on' => $expiresOn,
                    'issued_on' => today(),
                    'registrar_name' => $user->name,
                    'is_elective' => $current->isElective(),
                    'workplace' => $current->isElective() ? $current->placeOfPractice() : null,
                    'verification_token' => Str::random(32),
                ]);
                $certificate->update([
                    'card_path' => CertificateCard::store($current, $certificate),
                    'letter_path' => CertificateLetter::store($current, $certificate),
                ]);

                $current->update(['status' => TpcCertificateApplication::STATUS_DONE, 'tpc_nurse_id' => $nurse->id]);
                self::record($current, $user, '07', 'Sijil disahkan');
            },
        ));

        CertificateNotifier::approved($application);
    }

    /**
     * The nurse behind an approved application, with the details as they were just approved.
     */
    private static function putOnRecord(TpcCertificateApplication $application, CarbonInterface $startsOn): TpcNurse
    {
        $nurse = $application->nurse ?? TpcNurse::findByPassport($application->passport_no, $application->nationality) ?? new TpcNurse;
        $form = $application->form_data;

        $nurse->fill([
            'tpc_no' => $nurse->tpc_no ?? $application->legacy_tpc_no ?? TpcNumber::next(),
            'name' => $application->nurse_name,
            'passport_no' => $application->passport_no,
            'nationality' => $application->nationality,
            'gender' => $form['jantina'],
            'birth_date' => $form['tarikh_lahir'],
            'mailing_address' => $form['alamat_surat'],
            'phone' => $form['telefon'],
            'email' => $form['emel'],
            'first_certified_on' => $nurse->first_certified_on ?? $application->legacy_first_certified_on ?? ($application->isElective() ? null : $startsOn),
        ])->save();

        return $nurse;
    }

    public static function canSendBack(?User $user, TpcCertificateApplication $application): bool
    {
        return self::canApprove($user, $application);
    }

    /**
     * Step 07. Back to the TPC unit; the facility does not see the note.
     */
    public static function sendBack(User $user, TpcCertificateApplication $application, string $note): void
    {
        self::assertRole($user, 'pendaftar');
        $note = Transition::reason($note);

        Transition::run($application, [TpcCertificateApplication::STATUS_APPROVAL], function (TpcCertificateApplication $current) use ($user, $note): void {
            $current->update(['status' => TpcCertificateApplication::STATUS_GENERATION]);
            self::record($current, $user, '07', 'Dikembalikan kepada Unit TPC', $note, isInternal: true);
        });

        CertificateNotifier::sentBack($application, $note);
    }

    public static function canReject(?User $user, TpcCertificateApplication $application): bool
    {
        return self::canApprove($user, $application);
    }

    public static function reject(User $user, TpcCertificateApplication $application, string $reason): void
    {
        self::assertRole($user, 'pendaftar');
        $reason = Transition::reason($reason);

        Transition::run($application, [TpcCertificateApplication::STATUS_APPROVAL], function (TpcCertificateApplication $current) use ($user, $reason): void {
            $current->update(['status' => TpcCertificateApplication::STATUS_REJECTED, 'outcome_reason' => $reason]);
            self::record($current, $user, '07', 'Sijil tidak disahkan', $reason);
        });

        CertificateNotifier::rejected($application, $reason);
    }

    public static function canMarkPrinted(?User $user, TpcCertificateApplication $application): bool
    {
        return $application->status === TpcCertificateApplication::STATUS_DONE
            && $application->certificate?->printed_at === null
            && self::isApplicant($user, $application);
    }

    /**
     * Step 08. Only the first print is recorded; a lost card may be printed again at any time.
     */
    public static function markPrinted(User $user, TpcCertificateApplication $application): void
    {
        abort_unless(self::isApplicant($user, $application), 403);

        Transition::run($application, [TpcCertificateApplication::STATUS_DONE], function (TpcCertificateApplication $current) use ($user): void {
            if ($current->certificate->printed_at !== null) {
                return;
            }

            $current->certificate->update(['printed_at' => now()]);
            self::record($current, $user, '08', 'Kad TPC dicetak');
        });
    }

    private static function isTurnOf(?User $user, string $role, TpcCertificateApplication $application, string ...$statuses): bool
    {
        return ($user?->isRole($role) ?? false) && in_array($application->status, $statuses, true);
    }

    private static function assertRole(User $user, string $role): void
    {
        abort_unless($user->isRole($role), 403);
    }

    /**
     * @return list<string>
     */
    private static function statusesDue(string $code): array
    {
        return array_keys(self::FEES, $code, true);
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
     * What the facility need not type again. Contact details that a later facility gave are theirs, so they are left out.
     *
     * @return array<string, mixed>
     */
    private static function prefilledForm(TpcNurse $nurse, Facility $facility): array
    {
        $isLastFacility = $nurse->certificates()->latest('id')->value('facility_id') === $facility->id;

        return $isLastFacility
            ? self::formFromRecord($nurse)
            : Arr::only(self::formFromRecord($nurse), CertificateFormCatalog::IDENTITY_FIELDS);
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
            'form_data.tempat_penempatan' => ['nullable', 'string', 'max:255'],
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

        if (! $application->usesLegacyCertificate()) {
            $data = Arr::except($data, ['legacy_tpc_no', 'legacy_expires_on', 'legacy_first_certified_on']);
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
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function cleanReview(TpcCertificateApplication $application, array $data): array
    {
        Validator::make($data, [
            'review_data' => ['nullable', 'array'],
            'review_data.vor_received_on' => ['nullable', 'date', 'before_or_equal:today'],
            'review_data.vot_received_on' => ['nullable', 'date', 'before_or_equal:today'],
            'review_data.good_standing_received_on' => ['nullable', 'date', 'before_or_equal:today'],
            'review_data.exam_outcome' => ['nullable', Rule::in(array_keys(CertificateFormCatalog::EXAM_OUTCOMES))],
            'review_data.exam_passed_on' => ['nullable', 'date', 'before_or_equal:today'],
            'review_data.exam_exemption_reason' => ['nullable', 'string', 'max:1000'],
            'review_attachments' => ['nullable', 'array'],
            'review_attachment_names' => ['nullable', 'array'],
        ], [
            'date' => 'Tarikh tidak sah.',
            'before_or_equal' => 'Tarikh tidak boleh pada masa hadapan.',
            'in' => 'Pilihan tidak sah.',
            'max' => 'Isi tidak boleh melebihi :max aksara.',
        ])->validate();

        if (isset($data['review_data'])) {
            $data['review_data'] = Arr::only($data['review_data'], array_keys(CertificateFormCatalog::REVIEW_FIELDS));
        }

        if (isset($data['review_attachments'])) {
            $data['review_attachments'] = AttachmentPaths::own(
                $application->reviewDirectory(),
                $data['review_attachments'],
                array_keys(CertificateFormCatalog::REVIEW_ATTACHMENTS),
                'review_attachments',
            );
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
