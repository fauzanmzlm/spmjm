<?php

namespace App\Support\Tpc;

use App\Models\TpcCertificate;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\Workflow\Transition;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Changes to certificates that have been issued.
 */
class CertificateRegister
{
    public static function canCancel(?User $user, TpcCertificate $certificate): bool
    {
        return ($user?->isRole('unit_tpc') ?? false)
            && in_array($certificate->status(), [TpcCertificate::VALID, TpcCertificate::UPCOMING], true);
    }

    /**
     * A renewal can be cancelled before it starts, so the day it was issued counts as well.
     */
    public static function firstCancellationDay(TpcCertificate $certificate): CarbonInterface
    {
        return min(array_filter([$certificate->issued_on, $certificate->starts_on, today()]));
    }

    /**
     * End a certificate early, for example when the nurse leaves. Whatever was to follow it at the same facility ends
     * too, so the place in the quota is free and the code on the card stops saying "Sah". It waits for approvals in
     * progress, so a renewal approved at the same moment is not missed.
     */
    public static function cancel(User $user, TpcCertificate $certificate, string $cancelledOn, string $reason): void
    {
        abort_unless($user->isRole('unit_tpc'), 403);

        $reason = Transition::reason($reason);

        Validator::make(
            ['cancelled_on' => $cancelledOn],
            ['cancelled_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.self::firstCancellationDay($certificate)->toDateString()]],
            [
                'required' => 'Medan ini wajib diisi.',
                'date' => 'Tarikh tidak sah.',
                'before_or_equal' => 'Tarikh tidak boleh pada masa hadapan.',
                'after_or_equal' => 'Tarikh tidak boleh sebelum sijil dikeluarkan.',
            ],
        )->validate();

        Cache::lock('tpc-no', 30)->block(10, fn () => DB::transaction(function () use ($user, $certificate, $cancelledOn, $reason): void {
            $ending = TpcCertificate::query()
                ->inForce()
                ->where('tpc_nurse_id', $certificate->tpc_nurse_id)
                ->where('facility_id', $certificate->facility_id)
                ->whereDate('starts_on', '>=', $certificate->starts_on)
                ->lockForUpdate()
                ->get();

            if (! $ending->contains($certificate)) {
                throw ValidationException::withMessages(['status' => 'Sijil ini telah dikemas kini. Muat semula halaman.']);
            }

            foreach ($ending as $ended) {
                $ended->update(['cancelled_on' => $cancelledOn, 'cancelled_reason' => $reason, 'cancelled_by' => $user->id]);
                AuditLogger::log('update', $ended, meta: ['tpc' => 'batal_sijil', 'no_tpc' => $ended->tpc_no]);
            }

            CertificateWorkflow::closeRenewalsOf($user, $certificate, $reason);
        }));

        $certificate->refresh();
        CertificateNotifier::cancelled($certificate, $reason);
    }
}
