<?php

namespace App\Console\Commands;

use App\Models\LicenseAlertLog;
use App\Models\NurseLicense;
use App\Models\User;
use App\Support\LicenseRules;
use Filament\Notifications\Notification;
use Illuminate\Console\Command;

class NotifyLicenseExpiry extends Command
{
    protected $signature = 'licenses:notify-expiry';

    protected $description = 'Hantar amaran APC/RON/TPC yang hampir luput secara idempotent';

    public function handle(): int
    {
        $created = 0;

        NurseLicense::query()
            ->with(['nurse.licenses.licenseType', 'licenseType'])
            ->whereNotNull('expires_at')
            ->where('status', NurseLicense::STATUS_ACTIVE)
            ->notReplaced()
            ->each(function (NurseLicense $license) use (&$created): void {
                $bucket = LicenseRules::expiryBucket($license);

                if (! in_array($bucket, LicenseRules::THRESHOLDS, true)) {
                    return;
                }

                $alreadySent = LicenseAlertLog::query()
                    ->where('nurse_license_id', $license->id)
                    ->where('threshold_days', $bucket)
                    ->whereDate('alert_date', now()->toDateString())
                    ->exists();

                if ($alreadySent) {
                    return;
                }

                LicenseAlertLog::query()->create([
                    'nurse_license_id' => $license->id,
                    'threshold_days' => $bucket,
                    'alert_date' => now()->toDateString(),
                ]);

                $created++;
                $recipients = User::query()
                    ->whereIn('role', ['hr', 'admin'])
                    ->orWhere(function ($query) use ($license) {
                        $query->where('role', 'matron')->where('ward_id', $license->nurse?->ward_id);
                    })
                    ->orWhere(function ($query) use ($license) {
                        $query->where('role', 'nurse')->where('nurse_id', $license->nurse_id);
                    })
                    ->get();

                Notification::make()
                    ->title(($license->licenseType?->code ?? 'Lesen').' hampir luput')
                    ->body(($license->nurse?->name ?? 'Jururawat').' · '.$license->license_no.' · '.$bucket.' hari')
                    ->warning()
                    ->sendToDatabase($recipients);
            });

        $this->info("Amaran baharu: {$created}");

        return self::SUCCESS;
    }
}
