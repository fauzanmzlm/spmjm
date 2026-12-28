<?php

namespace App\Support\Registration;

use App\Filament\Resources\RegistrationApplications\RegistrationApplicationResource;
use App\Models\Payment;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Support\AccessScope;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Bell notifications of the APC and RON workflow, each to whoever has to act next. The reason for a RON, and what is
 * written about it, may name an illness, so those are only read in the application itself.
 */
class RegistrationNotifier
{
    /**
     * From the narrowest region to the widest, as User::regionLevel() names them.
     */
    private const REGION_LEVELS = ['fasiliti', 'negeri', 'kebangsaan'];

    public static function readyForReview(RegistrationApplication $application): void
    {
        $title = $application->kind === 'NA' ? 'Permohonan APC untuk disahkan' : 'Permohonan RON untuk disemak';

        self::send(self::reviewers($application), $application, self::notification($title)->info());
    }

    public static function returned(RegistrationApplication $application, string $reason): void
    {
        self::toApplicant($application, self::notification(self::name($application).' perlu dibetulkan')->warning(), $reason);
    }

    public static function feeDue(RegistrationApplication $application, Payment $bill): void
    {
        self::toApplicant($application, self::notification(self::name($application)." lengkap, sila bayar {$bill->amountLabel()}")->info());
    }

    public static function readyForApproval(RegistrationApplication $application): void
    {
        self::send(self::withRole('pendaftar', $application), $application, self::notification(self::name($application).' untuk diluluskan')->info());
    }

    public static function approved(RegistrationApplication $application): void
    {
        self::toApplicant($application, self::notification(self::name($application).' diluluskan')->success());
    }

    public static function rejected(RegistrationApplication $application, string $reason): void
    {
        self::toApplicant($application, self::notification(self::name($application).' ditolak')->danger(), $reason);
    }

    public static function closed(RegistrationApplication $application, string $reason): void
    {
        self::toApplicant($application, self::notification(self::name($application).' ditutup')->warning(), $reason);
    }

    /**
     * The ward's matrons, or else the HR closest to the nurse, for an APC. The APC unit for a RON.
     *
     * @return Collection<int, User>
     */
    private static function reviewers(RegistrationApplication $application): Collection
    {
        if ($application->kind === 'NR') {
            return self::withRole('unit_apc', $application);
        }

        $nurse = $application->nurse;
        $employers = self::withRole('matron', $application)
            ->merge(self::withRole('hr', $application))
            ->filter(fn (User $user): bool => AccessScope::canViewNurse($user, $nurse));

        [$matrons, $hr] = $employers->partition(fn (User $user): bool => $user->isRole('matron'));

        if ($matrons->isNotEmpty()) {
            return $matrons;
        }

        $byLevel = $hr->groupBy(fn (User $user): string => $user->regionLevel());

        foreach (self::REGION_LEVELS as $level) {
            if ($byLevel->has($level)) {
                return $byLevel->get($level);
            }
        }

        return collect();
    }

    /**
     * Active accounts of a role, without the applicant, who may not act on their own application.
     *
     * @return Collection<int, User>
     */
    private static function withRole(string $role, RegistrationApplication $application): Collection
    {
        return User::query()
            ->where('role', $role)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('nurse_id')->orWhere('nurse_id', '!=', $application->nurse_id))
            ->get();
    }

    private static function name(RegistrationApplication $application): string
    {
        return RegistrationApplication::KINDS[$application->kind];
    }

    private static function notification(string $title): Notification
    {
        return Notification::make()->title($title);
    }

    private static function toApplicant(RegistrationApplication $application, Notification $notification, ?string $detail = null): void
    {
        $recipients = User::query()->where('nurse_id', $application->nurse_id)->where('is_active', true)->get();
        $detail = $application->kind === 'NR' && $detail !== null ? 'Buka permohonan untuk melihat sebabnya.' : $detail;

        self::send($recipients, $application, $notification, $detail);
    }

    /**
     * @param  Collection<int, User>  $recipients
     */
    private static function send(Collection $recipients, RegistrationApplication $application, Notification $notification, ?string $detail = null): void
    {
        $subject = implode(' · ', array_filter([$application->reference_no, $application->nurse_name]));

        $notification
            ->body(filled($detail) ? "{$subject}: {$detail}" : $subject)
            ->actions([
                Action::make('lihat')
                    ->label('Lihat permohonan')
                    ->url(RegistrationApplicationResource::getUrl('view', ['record' => $application], isAbsolute: false, panel: 'admin'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($recipients);
    }
}
