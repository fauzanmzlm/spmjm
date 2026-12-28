<?php

namespace App\Console\Commands;

use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Support\Tpc\QuotaNotifier;
use Illuminate\Console\Command;

class NotifyQuotaExpiry extends Command
{
    private const MONTHS_BEFORE = 2;

    protected $signature = 'tpc:notify-quota-expiry';

    protected $description = 'Ingatkan fasiliti sekali, dua bulan sebelum kuota JTWA tamat';

    public function handle(): int
    {
        $sent = 0;

        TpcQuota::query()
            ->with('facility')
            ->whereNull('reminded_at')
            ->whereDate('expires_on', '>=', today())
            ->whereDate('expires_on', '<=', today()->addMonthsNoOverflow(self::MONTHS_BEFORE))
            ->eachById(function (TpcQuota $quota) use (&$sent): void {
                $isRenewed = TpcQuota::latestFor($quota->facility_id)?->isNot($quota) ?? false;

                $isBeingRenewed = TpcQuotaApplication::query()
                    ->where('facility_id', $quota->facility_id)
                    ->where('type', 'RK')
                    ->whereIn('status', [TpcQuotaApplication::STATUS_REVIEW, TpcQuotaApplication::STATUS_APPROVAL])
                    ->exists();

                if ($isRenewed || $isBeingRenewed || ! QuotaNotifier::expiring($quota)) {
                    return;
                }

                $quota->update(['reminded_at' => now()]);
                $sent++;
            });

        $this->info("Peringatan dihantar: {$sent}");

        return self::SUCCESS;
    }
}
