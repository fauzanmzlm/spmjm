<?php

namespace App\Support\Tpc;

use App\Models\TpcCertificateApplication;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

/**
 * Bell notifications of the certificate workflow, each to whoever has to act next.
 */
class CertificateNotifier
{
    public static function readyForReview(TpcCertificateApplication $application): void
    {
        self::toRole('unit_tpc', $application, self::notification('Permohonan TPC untuk disemak')->info());
    }

    private static function notification(string $title): Notification
    {
        return Notification::make()->title($title);
    }

    private static function toRole(string $role, TpcCertificateApplication $application, Notification $notification, ?string $detail = null): void
    {
        self::send(User::query()->where('role', $role), $application, $notification, $detail);
    }

    /**
     * @param  Builder<User>  $recipients
     */
    private static function send(Builder $recipients, TpcCertificateApplication $application, Notification $notification, ?string $detail): void
    {
        $subject = "{$application->reference_no} · {$application->nurse_name} · {$application->facility->name}";

        $notification
            ->body(filled($detail) ? "{$subject}: {$detail}" : $subject)
            ->sendToDatabase($recipients->where('is_active', true)->get());
    }
}
