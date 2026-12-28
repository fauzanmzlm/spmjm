<?php

namespace App\Support\Tpc;

use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

/**
 * Bell notifications of the quota workflow, each to whoever has to act next. The facility hears only that its
 * application is incomplete or that the letter has arrived.
 */
class QuotaNotifier
{
    public static function submitted(TpcQuotaApplication $application): void
    {
        self::toRole('unit_tpc', $application, self::notification('Permohonan kuota untuk disemak')->info());
    }

    public static function returnedIncomplete(TpcQuotaApplication $application, string $reason): void
    {
        self::toFacility($application, self::notification('Permohonan kuota tidak lengkap')->warning(), $reason);
    }

    public static function forwarded(TpcQuotaApplication $application): void
    {
        self::toRole('pendaftar', $application, self::notification('Permohonan kuota lengkap untuk kelulusan')->info());
    }

    public static function decided(TpcQuotaApplication $application): void
    {
        self::toRole('unit_tpc', $application, $application->isApproved()
            ? self::notification('Surat kuota diluluskan')->success()
            : self::notification('Permohonan kuota tidak diluluskan')->warning(), $application->decision_reason);
    }

    public static function sentBackToUnit(TpcQuotaApplication $application, string $note): void
    {
        self::toRole('unit_tpc', $application, self::notification('Surat kuota dikembalikan')->warning(), $note);
    }

    public static function letterSent(TpcQuotaApplication $application): void
    {
        self::toFacility($application, self::notification('Surat keputusan kuota diterima')->success());
    }

    private static function notification(string $title): Notification
    {
        return Notification::make()->title($title);
    }

    private static function toRole(string $role, TpcQuotaApplication $application, Notification $notification, ?string $detail = null): void
    {
        self::send(User::query()->where('role', $role), $application, $notification, $detail);
    }

    private static function toFacility(TpcQuotaApplication $application, Notification $notification, ?string $detail = null): void
    {
        self::send(
            User::query()->where('role', 'fasiliti')->where('facility_id', $application->facility_id),
            $application,
            $notification,
            $detail,
        );
    }

    /**
     * @param  Builder<User>  $recipients
     */
    private static function send(Builder $recipients, TpcQuotaApplication $application, Notification $notification, ?string $detail): void
    {
        $subject = "{$application->reference_no} · {$application->facility->name}";

        $notification
            ->body(filled($detail) ? "{$subject}: {$detail}" : $subject)
            ->actions([
                Action::make('lihat')
                    ->label('Lihat permohonan')
                    ->url(TpcQuotaApplicationResource::getUrl('view', ['record' => $application], isAbsolute: false, panel: 'admin'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($recipients->where('is_active', true)->get());
    }
}
