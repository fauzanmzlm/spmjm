<?php

namespace App\Support\Tpc;

use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Filament\Resources\TpcCertificates\TpcCertificateResource;
use App\Models\Payment;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\User;
use Filament\Actions\Action;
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

    public static function returnedIncomplete(TpcCertificateApplication $application, string $reason): void
    {
        self::toFacility($application, self::notification('Permohonan TPC tidak lengkap')->warning(), $reason);
    }

    public static function certificateFeeDue(TpcCertificateApplication $application, Payment $bill): void
    {
        self::toFacility($application, self::notification("Permohonan TPC lengkap, sila bayar {$bill->amountLabel()}")->info());
    }

    public static function readyToGenerate(TpcCertificateApplication $application): void
    {
        self::toRole('unit_tpc', $application, self::notification('Bayaran diterima, sijil TPC boleh dijana')->info());
    }

    public static function readyForApproval(TpcCertificateApplication $application): void
    {
        self::toRole('pendaftar', $application, self::notification('Sijil TPC untuk disahkan')->info());
    }

    public static function sentBack(TpcCertificateApplication $application, string $note): void
    {
        self::toRole('unit_tpc', $application, self::notification('Sijil TPC dikembalikan oleh Pendaftar')->warning(), $note);
    }

    public static function approved(TpcCertificateApplication $application): void
    {
        self::toFacility($application, self::notification('Sijil TPC telah disahkan')->success(), 'Kad dan surat boleh dicetak.');
    }

    public static function rejected(TpcCertificateApplication $application, string $reason): void
    {
        self::toFacility($application, self::notification('Sijil TPC tidak disahkan')->danger(), $reason);
    }

    public static function cancelled(TpcCertificate $certificate, string $reason): void
    {
        self::notification('Sijil TPC dibatalkan')
            ->warning()
            ->body("{$certificate->tpc_no} · {$certificate->nurse->name} · {$certificate->facility->name}: {$reason}")
            ->sendToDatabase(self::facilityUsers($certificate->facility_id)->where('is_active', true)->get());
    }

    /**
     * Returns false when the facility has nobody to tell.
     */
    public static function expiring(TpcCertificate $certificate): bool
    {
        $recipients = self::facilityUsers($certificate->facility_id)->where('is_active', true)->get();

        if ($recipients->isEmpty()) {
            return false;
        }

        self::notification('Sijil TPC akan tamat')
            ->body("{$certificate->tpc_no} · {$certificate->nurse->name}: tamat pada {$certificate->expires_on->format('d/m/Y')}. Mohon pembaharuan sebelum tarikh itu.")
            ->warning()
            ->actions([self::link('Lihat sijil', TpcCertificateResource::getUrl(isAbsolute: false, panel: 'admin'))])
            ->sendToDatabase($recipients);

        return true;
    }

    public static function closed(TpcCertificateApplication $application, string $reason): void
    {
        self::toFacility($application, self::notification('Permohonan TPC ditutup')->warning(), $reason);
    }

    private static function notification(string $title): Notification
    {
        return Notification::make()->title($title);
    }

    private static function toRole(string $role, TpcCertificateApplication $application, Notification $notification, ?string $detail = null): void
    {
        self::send(User::query()->where('role', $role), $application, $notification, $detail);
    }

    private static function toFacility(TpcCertificateApplication $application, Notification $notification, ?string $detail = null): void
    {
        self::send(self::facilityUsers($application->facility_id), $application, $notification, $detail);
    }

    private static function link(string $label, string $url): Action
    {
        return Action::make('lihat')->label($label)->url($url)->markAsRead();
    }

    /**
     * @return Builder<User>
     */
    private static function facilityUsers(int $facilityId): Builder
    {
        return User::query()->where('role', 'fasiliti')->where('facility_id', $facilityId);
    }

    /**
     * @param  Builder<User>  $recipients
     */
    private static function send(Builder $recipients, TpcCertificateApplication $application, Notification $notification, ?string $detail): void
    {
        $subject = "{$application->reference_no} · {$application->nurse_name} · {$application->facility->name}";

        $notification
            ->body(filled($detail) ? "{$subject}: {$detail}" : $subject)
            ->actions([self::link('Lihat permohonan', TpcCertificateApplicationResource::getUrl('view', ['record' => $application], isAbsolute: false, panel: 'admin'))])
            ->sendToDatabase($recipients->where('is_active', true)->get());
    }
}
