<?php

namespace App\Console\Commands;

use App\Models\TpcCertificate;
use App\Support\Tpc\CertificateEligibility;
use App\Support\Tpc\CertificateNotifier;
use Illuminate\Console\Command;

class NotifyCertificateExpiry extends Command
{
    protected $signature = 'tpc:notify-certificate-expiry';

    protected $description = 'Ingatkan fasiliti sekali, dua bulan sebelum sijil TPC tamat';

    public function handle(): int
    {
        $sent = 0;

        TpcCertificate::query()
            ->with(['facility', 'nurse'])
            ->forEmployment()
            ->inForce()
            ->whereNull('reminded_at')
            ->whereDate('expires_on', '<=', today()->addMonthsNoOverflow(TpcCertificate::REMINDER_MONTHS))
            ->eachById(function (TpcCertificate $certificate) use (&$sent): void {
                // Already renewed, or a renewal is on its way. Looked at again tomorrow in case that one is closed.
                $needsNoRenewal = CertificateEligibility::renewalBlock($certificate->facility, $certificate->nurse) !== null;

                if ($needsNoRenewal || ! CertificateNotifier::expiring($certificate)) {
                    return;
                }

                $certificate->update(['reminded_at' => now()]);
                $sent++;
            });

        $this->info("Peringatan dihantar: {$sent}");

        return self::SUCCESS;
    }
}
