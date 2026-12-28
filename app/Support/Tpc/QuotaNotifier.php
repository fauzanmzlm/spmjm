<?php

namespace App\Support\Tpc;

use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\TpcQuota;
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

    /**
     * Remind the facility to renew. False when it has no active account to remind, so the reminder can be sent later.
     */
    public static function expiring(TpcQuota $quota): bool
    {
        $recipients = self::facilityUsers($quota->facility_id)->where('is_active', true)->get();

        if ($recipients->isEmpty()) {
            return false;
        }

        self::notification('Kuota JTWA akan tamat')
            ->body("Kuota {$quota->count} orang tamat pada {$quota->expires_on->format('d/m/Y')}. Mohon pembaharuan sebelum tarikh itu.")
            ->warning()
            ->actions([self::link('Mohon pembaharuan', TpcQuotaApplicationResource::getUrl('index', ['jenis' => 'RK'], isAbsolute: false, panel: 'admin'))])
            ->sendToDatabase($recipients);

        return true;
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
        self::send(self::facilityUsers($application->facility_id), $application, $notification, $detail);
    }

    /**
     * @return Builder<User>
     */
    private static function facilityUsers(int $facilityId): Builder
    {
        return User::query()->where('role', 'fasiliti')->where('facility_id', $facilityId);
    }

    private static function link(string $label, string $url): Action
    {
        return Action::make('lihat')->label($label)->url($url)->markAsRead();
    }

    /**
     * @param  Builder<User>  $recipients
     */
    private static function send(Builder $recipients, TpcQuotaApplication $application, Notification $notification, ?string $detail): void
    {
        $subject = "{$application->reference_no} · {$application->facility->name}";

        $notification
            ->body(filled($detail) ? "{$subject}: {$detail}" : $subject)
            ->actions([self::link('Lihat permohonan', TpcQuotaApplicationResource::getUrl('view', ['record' => $application], isAbsolute: false, panel: 'admin'))])
            ->sendToDatabase($recipients->where('is_active', true)->get());
    }
}
