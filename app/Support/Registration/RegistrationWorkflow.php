<?php

namespace App\Support\Registration;

use App\Models\Nurse;
use App\Models\Payment;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\PaymentLedger;
use App\Support\Workflow\AttachmentPaths;
use App\Support\Workflow\RunningNumber;
use App\Support\Workflow\Transition;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Every change of a registration application, from the nurse's draft to the registrar's decision. The steps are the same
 * for every kind; what differs comes from its ApplicationKind.
 */
class RegistrationWorkflow
{
    /**
     * The only fields an applicant may write; everything else belongs to the workflow.
     *
     * @var list<string>
     */
    public const DRAFT_FIELDS = ['year', 'years', 'apc_type_id', 'form_data', 'attachments', 'attachment_names', 'declaration_accepted'];

    /**
     * What the fee was worked out from, so it is fixed once paid.
     *
     * @var list<string>
     */
    private const PAID_FIELDS = ['year', 'years', 'apc_type_id'];

    /**
     * @var list<string>
     */
    private const EDITABLE = [RegistrationApplication::STATUS_DRAFT, RegistrationApplication::STATUS_INCOMPLETE];

    /**
     * @var list<string>
     */
    private const WITHDRAWABLE = [
        RegistrationApplication::STATUS_REVIEW,
        RegistrationApplication::STATUS_INCOMPLETE,
        RegistrationApplication::STATUS_PAYMENT,
    ];

    /**
     * The stage at which an application stops when it is closed.
     *
     * @var array<string, 'review'|'pay'|'decide'>
     */
    private const STAGES = [
        RegistrationApplication::STATUS_REVIEW => 'review',
        RegistrationApplication::STATUS_INCOMPLETE => 'review',
        RegistrationApplication::STATUS_PAYMENT => 'pay',
        RegistrationApplication::STATUS_APPROVAL => 'decide',
    ];

    /**
     * Start an application, or open the draft of the same kind that is already there.
     */
    public static function start(User $user, string $kind): RegistrationApplication
    {
        abort_unless($user->nurse_id !== null && RegistrationAccess::canViewModule($user, $kind), 403);

        return DB::transaction(function () use ($user, $kind): RegistrationApplication {
            $nurse = Nurse::query()->lockForUpdate()->findOrFail($user->nurse_id);
            $rules = ApplicationKind::for($kind);
            self::assertEligible($rules->block($nurse));

            $draft = $nurse->registrationApplications()
                ->where('kind', $kind)
                ->where('status', RegistrationApplication::STATUS_DRAFT)
                ->first();

            if ($draft !== null) {
                return $draft;
            }

            $application = $nurse->registrationApplications()->make(['kind' => $kind, ...$rules->defaults($nurse)])->setRelation('nurse', $nurse);
            $application->fill($rules->snapshot($application))->save();

            AuditLogger::log('create', $application, meta: ['pendaftaran' => 'draf', 'jenis' => $kind]);

            return $application;
        });
    }

    public static function canEdit(?User $user, RegistrationApplication $application): bool
    {
        return in_array($application->status, self::EDITABLE, true) && RegistrationAccess::isApplicant($user, $application);
    }

    /**
     * Fields the applicant can no longer change.
     *
     * @return list<string>
     */
    public static function lockedFields(RegistrationApplication $application): array
    {
        return $application->isPaid() ? self::PAID_FIELDS : [];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function saveDraft(User $user, RegistrationApplication $application, array $data): void
    {
        self::assertApplicant($user, $application);

        Transition::run($application, self::EDITABLE, function (RegistrationApplication $current) use ($data): void {
            $data = Arr::except(Arr::only($data, self::DRAFT_FIELDS), self::lockedFields($current));
            self::fillDraft($current, $data);
            $current->save();

            AuditLogger::log('update', $current, meta: ['pendaftaran' => 'simpan_draf']);
        });
    }

    public static function canDelete(?User $user, RegistrationApplication $application): bool
    {
        return $application->status === RegistrationApplication::STATUS_DRAFT && RegistrationAccess::isApplicant($user, $application);
    }

    public static function deleteDraft(User $user, RegistrationApplication $application): void
    {
        self::assertApplicant($user, $application);

        Transition::run($application, [RegistrationApplication::STATUS_DRAFT], function (RegistrationApplication $current): void {
            AuditLogger::log('delete', $current, meta: ['pendaftaran' => 'padam_draf', 'jenis' => $current->kind]);
            $current->delete();
        });

        Storage::disk('local')->deleteDirectory($application->storageDirectory());
    }

    /**
     * A first submission gets its reference number; a corrected one goes back to the same review. The day of the first
     * submission is kept, because closing dates and the fine go by it.
     */
    public static function submit(User $user, RegistrationApplication $application): void
    {
        self::assertApplicant($user, $application);

        Cache::lock('pendaftaran-hantar', 10)->block(5, fn () => self::change(
            $application,
            self::EDITABLE,
            function (RegistrationApplication $current, ApplicationKind $kind) use ($user): void {
                $isCorrection = $current->status === RegistrationApplication::STATUS_INCOMPLETE;

                $current->fill($kind->snapshot($current));
                self::assertEligible($kind->block($current->nurse, $current));
                RegistrationSubmission::validate($current);

                $current->fill([
                    'status' => RegistrationApplication::STATUS_REVIEW,
                    'reference_no' => $current->reference_no
                        ?? RunningNumber::next('registration_applications', 'reference_no', "PA-{$current->kind}-".now()->year.'-'),
                    'submitted_at' => $current->submitted_at ?? now(),
                ])->save();

                self::record($current, $user, $kind->step($isCorrection ? 'correct' : 'submit'), $isCorrection ? 'Permohonan dihantar semula' : 'Permohonan dihantar');
            },
        ));

        RegistrationNotifier::readyForReview($application);
    }

    public static function canWithdraw(?User $user, RegistrationApplication $application): bool
    {
        return in_array($application->status, self::WITHDRAWABLE, true)
            && RegistrationAccess::isApplicant($user, $application)
            && ! $application->isPaid();
    }

    /**
     * Fees are not refunded, so an application that was paid for runs its course.
     */
    public static function withdraw(User $user, RegistrationApplication $application): void
    {
        self::assertApplicant($user, $application);

        Transition::run($application, self::WITHDRAWABLE, function (RegistrationApplication $current) use ($user): void {
            if ($current->isPaid()) {
                throw ValidationException::withMessages(['status' => 'Permohonan yang sudah dibayar tidak boleh ditarik balik.']);
            }

            $current->update(['status' => RegistrationApplication::STATUS_CLOSED, 'outcome_reason' => 'Ditarik balik oleh pemohon.']);
            self::record($current, $user, ApplicationKind::for($current->kind)->step('submit'), 'Permohonan ditarik balik');
        });
    }

    /**
     * The applicant has to declare the corrected application again, but pays nothing twice.
     */
    public static function returnForCorrection(User $user, RegistrationApplication $application, string $reason): void
    {
        abort_unless(RegistrationAccess::canReview($user, $application), 403);
        $reason = Transition::reason($reason);

        Transition::run($application, [RegistrationApplication::STATUS_REVIEW], function (RegistrationApplication $current) use ($user, $reason): void {
            $current->update(['status' => RegistrationApplication::STATUS_INCOMPLETE, 'declaration_accepted' => false]);
            self::record($current, $user, ApplicationKind::for($current->kind)->step('review'), 'Dipulangkan untuk dibetulkan', $reason);
        });

        RegistrationNotifier::returned($application, $reason);
    }

    /**
     * The reviewer vouches for every statement of the kind. Then the fee falls due, unless there is none or it was paid
     * before a correction. Only the registrar can end what was paid for, so that always goes on to them.
     *
     * @param  array<string, bool>  $checks
     */
    public static function confirm(User $user, RegistrationApplication $application, array $checks): void
    {
        abort_unless(RegistrationAccess::canReview($user, $application), 403);

        $bill = null;

        self::change($application, [RegistrationApplication::STATUS_REVIEW], function (RegistrationApplication $current, ApplicationKind $kind) use ($user, $checks, &$bill): void {
            self::assertEligible(($current->isPaid() ? null : self::blockReason($current)) ?? $kind->reviewBlock($current));
            $statements = $kind->reviewChecks($current);
            self::assertChecked($statements, $checks);

            $fee = $current->isPaid() ? null : $kind->fee($current);

            $current->update([
                'status' => $fee === null ? RegistrationApplication::STATUS_APPROVAL : RegistrationApplication::STATUS_PAYMENT,
                'review_data' => ['pengesahan' => array_values($statements), ...$kind->reviewFigures($current)],
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]);
            self::record($current, $user, $kind->step('review'), 'Permohonan disahkan');

            if ($fee !== null) {
                $bill = PaymentLedger::open($current, $kind->licenseCode(), ...$fee);
                self::record($current, $user, $kind->step('bill'), "Bil {$bill->bill_no} dijana ({$bill->amountLabel()})");
            }
        });

        $bill === null ? RegistrationNotifier::readyForApproval($application) : RegistrationNotifier::feeDue($application, $bill);
    }

    /**
     * The bill the application is waiting for, or null when nothing is due.
     */
    public static function duePayment(RegistrationApplication $application): ?Payment
    {
        return $application->status === RegistrationApplication::STATUS_PAYMENT
            ? $application->payments()->whereNull('paid_at')->latest('id')->first()
            : null;
    }

    /**
     * Why the application can no longer be approved, or null. Fees are not refunded, so this is asked before one is
     * billed or paid as well.
     */
    public static function blockReason(RegistrationApplication $application): ?string
    {
        $kind = ApplicationKind::for($application->kind);
        $isEnded = $kind->period($application, now())[1]->lt(today());

        return $kind->block($application->nurse, $application) ?? ($isEnded ? 'Tahun yang dimohon telah tamat. '.match ($application->status) {
            RegistrationApplication::STATUS_REVIEW => 'Pulangkan permohonan supaya jururawat menarik balik dan memohon semula.',
            RegistrationApplication::STATUS_PAYMENT => 'Tarik balik permohonan ini dan mohon semula.',
            default => 'Tolak permohonan ini.',
        } : null);
    }

    public static function canPay(?User $user, RegistrationApplication $application): bool
    {
        return $application->status === RegistrationApplication::STATUS_PAYMENT
            && RegistrationAccess::isApplicant($user, $application)
            && self::blockReason($application) === null;
    }

    public static function confirmPayment(User $user, RegistrationApplication $application, string $channel): void
    {
        self::assertApplicant($user, $application);

        self::change($application, [RegistrationApplication::STATUS_PAYMENT], function (RegistrationApplication $current, ApplicationKind $kind) use ($user, $channel): void {
            self::assertEligible(self::blockReason($current));
            $payment = self::duePayment($current);
            PaymentLedger::settle($payment, $user, $channel);

            $current->update(['status' => RegistrationApplication::STATUS_APPROVAL]);
            self::record($current, $user, $kind->step('pay'), "Bayaran {$payment->amountLabel()} diterima (resit {$payment->receipt_no})");
        });

        RegistrationNotifier::readyForApproval($application);
    }

    public static function failPayment(User $user, RegistrationApplication $application): void
    {
        self::assertApplicant($user, $application);

        Transition::run($application, [RegistrationApplication::STATUS_PAYMENT], function (RegistrationApplication $current) use ($user): void {
            $payment = self::duePayment($current);
            PaymentLedger::fail($payment);
            self::record($current, $user, ApplicationKind::for($current->kind)->step('pay'), "Bayaran {$payment->amountLabel()} tidak berjaya");
        });
    }

    /**
     * Everything that could have changed since the submission is checked again. The lock is taken before the
     * transaction, so every approval sees the numbers given out before.
     */
    public static function approve(User $user, RegistrationApplication $application): void
    {
        abort_unless(RegistrationAccess::canDecide($user, $application), 403);

        Cache::lock('pendaftaran-nombor', 30)->block(10, fn () => self::change(
            $application,
            [RegistrationApplication::STATUS_APPROVAL],
            function (RegistrationApplication $current, ApplicationKind $kind) use ($user): void {
                self::assertEligible(self::blockReason($current) ?? $kind->reviewBlock($current));

                [$license, $replaced] = LicenseIssuer::issue($current, $user);

                $current->update(['status' => RegistrationApplication::STATUS_DONE, 'decided_by' => $user->id, 'decided_at' => now()]);
                self::record($current, $user, $kind->step('decide'), 'Permohonan diluluskan');

                foreach ($replaced as $old) {
                    self::record($current, $user, $kind->step('replace'), "{$old->licenseType->code} {$old->license_no} dibatalkan");
                }

                self::record($current, $user, $kind->step('issue'), "{$kind->steps()[$kind->step('issue')]} {$license->license_no} dikeluarkan");
            },
        ));

        RegistrationNotifier::approved($application);
    }

    /**
     * Back to the applicant, and from there through the review again.
     */
    public static function sendBack(User $user, RegistrationApplication $application, string $reason): void
    {
        abort_unless(RegistrationAccess::canDecide($user, $application), 403);
        $reason = Transition::reason($reason);

        Transition::run($application, [RegistrationApplication::STATUS_APPROVAL], function (RegistrationApplication $current) use ($user, $reason): void {
            $current->update(['status' => RegistrationApplication::STATUS_INCOMPLETE, 'declaration_accepted' => false]);
            self::record($current, $user, ApplicationKind::for($current->kind)->step('decide'), 'Dipulangkan oleh Pendaftar', $reason);
        });

        RegistrationNotifier::returned($application, $reason);
    }

    public static function reject(User $user, RegistrationApplication $application, string $reason): void
    {
        abort_unless(RegistrationAccess::canDecide($user, $application), 403);
        $reason = Transition::reason($reason);

        Transition::run($application, [RegistrationApplication::STATUS_APPROVAL], function (RegistrationApplication $current) use ($user, $reason): void {
            $current->update([
                'status' => RegistrationApplication::STATUS_REJECTED,
                'outcome_reason' => $reason,
                'decided_by' => $user->id,
                'decided_at' => now(),
            ]);
            self::record($current, $user, ApplicationKind::for($current->kind)->step('decide'), 'Permohonan ditolak', $reason);
        });

        RegistrationNotifier::rejected($application, $reason);
    }

    /**
     * End what a nurse who left or died can no longer finish. Part of recording that, and only ever called from there.
     *
     * @param  string|null  $kind  one kind, or every kind when null
     */
    public static function closeRunning(Nurse $nurse, ?string $kind, string $reason): void
    {
        $running = $nurse->registrationApplications()->running()->when($kind, fn ($query) => $query->where('kind', $kind))->get();

        foreach ($running as $application) {
            Transition::run($application, array_keys(self::STAGES), function (RegistrationApplication $current) use ($reason): void {
                $step = ApplicationKind::for($current->kind)->step(self::STAGES[$current->status]);
                $current->update(['status' => RegistrationApplication::STATUS_CLOSED, 'outcome_reason' => $reason]);
                self::record($current, auth()->user(), $step, 'Permohonan ditutup', $reason);
            });

            RegistrationNotifier::closed($application, $reason);
        }
    }

    /**
     * Change an application with its nurse locked first, so nothing about the nurse changes underway and two of their
     * applications never run at once.
     *
     * @param  list<string>  $from
     * @param  Closure(RegistrationApplication, ApplicationKind): void  $change
     */
    private static function change(RegistrationApplication $application, array $from, Closure $change): void
    {
        DB::transaction(function () use ($application, $from, $change): void {
            $nurse = Nurse::query()->lockForUpdate()->findOrFail($application->nurse_id);

            Transition::run($application, $from, fn (RegistrationApplication $current) => $change(
                $current->setRelation('nurse', $nurse),
                ApplicationKind::for($current->kind),
            ));
        });
    }

    /**
     * Drafts may be incomplete, but what is saved must fit the columns, name an open year and only point at the
     * application's own files.
     *
     * @param  array<string, mixed>  $data
     */
    private static function fillDraft(RegistrationApplication $application, array $data): void
    {
        $kind = ApplicationKind::for($application->kind);

        Validator::make($data, [
            'year' => ['nullable', Rule::in([...$kind->openYears($application->nurse), $application->year])],
            'years' => ['nullable', 'integer', 'between:1,'.RonKind::MAX_YEARS],
            'apc_type_id' => ['nullable', Rule::exists('apc_types', 'id')->where('is_active', true)],
            'form_data' => ['nullable', 'array'],
            'form_data.*' => ['nullable', 'max:1000'],
            'attachments' => ['nullable', 'array'],
            'attachment_names' => ['nullable', 'array'],
            'declaration_accepted' => ['nullable', 'boolean'],
        ], [
            'max' => 'Isi tidak boleh melebihi :max aksara.',
            'in' => 'Pilihan tidak sah.',
            'exists' => 'Pilihan tidak sah.',
            'between' => 'Nilai mesti antara :min hingga :max.',
        ])->validate();

        $application->fill(Arr::only($data, ['year', 'apc_type_id', 'attachment_names']));
        $application->years = $data['years'] ?? $application->years;
        $application->declaration_accepted = $data['declaration_accepted'] ?? $application->declaration_accepted;

        if (isset($data['form_data'])) {
            $application->form_data = array_filter(
                Arr::only($data['form_data'], array_keys($kind->fields())),
                fn (mixed $value): bool => ! is_array($value),
            );
        }

        $application->fill($kind->snapshot($application));

        if (isset($data['attachments'])) {
            $wanted = array_keys($kind->attachments($application));
            $application->attachments = AttachmentPaths::own($application->storageDirectory(), Arr::only($data['attachments'], $wanted), $wanted);
        }
    }

    /**
     * @param  array<string, string>  $statements
     * @param  array<string, bool>  $checks
     */
    private static function assertChecked(array $statements, array $checks): void
    {
        $missing = array_filter(array_keys($statements), fn (string $check): bool => ($checks[$check] ?? false) !== true);

        if ($missing !== []) {
            throw ValidationException::withMessages(array_fill_keys(
                array_map(fn (string $check): string => "checks.{$check}", $missing),
                'Tandakan pengesahan ini.',
            ));
        }
    }

    private static function assertApplicant(User $user, RegistrationApplication $application): void
    {
        abort_unless(RegistrationAccess::isApplicant($user, $application), 403);
    }

    private static function assertEligible(?string $blockReason): void
    {
        if ($blockReason !== null) {
            throw ValidationException::withMessages(['kelayakan' => $blockReason]);
        }
    }

    private static function record(
        RegistrationApplication $application,
        ?User $actor,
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
            'actor_id' => $actor?->id,
        ]);

        AuditLogger::log('update', $application, meta: ['pendaftaran' => $action, 'langkah' => $step, 'rujukan' => $application->reference_no]);
    }
}
