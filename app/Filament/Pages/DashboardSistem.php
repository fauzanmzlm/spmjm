<?php

namespace App\Filament\Pages;

use App\Filament\Resources\RegistrationApplications\RegistrationApplicationResource;
use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\RegistrationApplication;
use App\Models\TpcCertificateApplication;
use App\Models\TpcQuotaApplication;
use App\Support\Registration\RegistrationAccess;
use App\Support\SpmjmMenu;
use App\Support\Tpc\CertificateAccess;
use App\Support\Tpc\QuotaAccess;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class DashboardSistem extends Page
{
    protected static bool $isDiscovered = false;

    protected string $view = 'filament.pages.dashboard-sistem';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Dashboard';

    protected static ?int $navigationSort = -2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public static function shouldRegisterNavigation(): bool
    {
        return SpmjmMenu::canSeeStaffModules(auth()->user()) || (auth()->user()?->handlesApplications() ?? false);
    }

    public static function canAccess(): bool
    {
        return filled(auth()->user()?->role);
    }

    public static function getRoutePath(Panel $panel): string
    {
        return '/';
    }

    public function mount(): void
    {
        if (auth()->user()?->isRole('nurse')) {
            $this->redirect(ProfilSaya::getUrl());
        }
    }

    public function getTitle(): string|Htmlable
    {
        return 'Dashboard';
    }

    public function getHeading(): string|Htmlable
    {
        return 'Dashboard SPMJM';
    }

    /**
     * Applications waiting for this user, whichever part they take in the TPC, APC or RON workflow. Empty when nothing is.
     *
     * @return list<array{label: string, count: int, url: string}>
     */
    public function getPendingTasks(): array
    {
        $user = auth()->user();

        $tasks = [];

        foreach (RegistrationApplication::KINDS as $kind => $label) {
            $tasks[] = ['label' => $label, 'count' => RegistrationAccess::pendingCount($user, $kind), 'url' => RegistrationApplicationResource::listUrl($kind)];
        }

        foreach ($user->isTpcRole() ? TpcQuotaApplication::TYPES : [] as $type => $label) {
            $tasks[] = ['label' => $label, 'count' => QuotaAccess::pendingCount($user, $type), 'url' => TpcQuotaApplicationResource::listUrl($type)];
        }

        foreach ($user->isTpcRole() ? TpcCertificateApplication::TYPES : [] as $type => $label) {
            $tasks[] = ['label' => $label, 'count' => CertificateAccess::pendingCount($user, $type), 'url' => TpcCertificateApplicationResource::listUrl($type)];
        }

        return array_values(array_filter($tasks, fn (array $task): bool => $task['count'] > 0));
    }

    /**
     * @return list<array{label: string, items: list<array{label: string, url: string, placeholder: bool}>}>
     */
    public function getModules(): array
    {
        return SpmjmMenu::dashboardModules(auth()->user());
    }
}
