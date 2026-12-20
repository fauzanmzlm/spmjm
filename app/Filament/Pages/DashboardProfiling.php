<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\CompletenessChart;
use App\Filament\Widgets\ExpiringCpd;
use App\Filament\Widgets\ExpiryAlerts;
use App\Filament\Widgets\IncompleteProfiles;
use App\Filament\Widgets\PendingApprovals;
use App\Filament\Widgets\PendingDocuments;
use App\Filament\Widgets\ProfilingStats;
use App\Filament\Widgets\RecentPlacements;
use App\Filament\Widgets\StatusChart;
use App\Filament\Widgets\UpcomingCredentialReviews;
use App\Filament\Widgets\WardDistributionChart;
use App\Support\SpmjmMenu;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class DashboardProfiling extends Page
{
    protected static bool $isDiscovered = false;

    protected string $view = 'filament.pages.dashboard-profiling';

    protected static ?string $slug = 'profiling-dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Dashboard Profiling';

    protected static ?int $navigationSort = 1;

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public static function shouldRegisterNavigation(): bool
    {
        return SpmjmMenu::canSeeStaffModules(auth()->user());
    }

    public static function canAccess(): bool
    {
        return SpmjmMenu::canSeeStaffModules(auth()->user());
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ProfilingStats::class,
            StatusChart::class,
            WardDistributionChart::class,
            CompletenessChart::class,
            ExpiryAlerts::class,
            IncompleteProfiles::class,
            PendingApprovals::class,
            PendingDocuments::class,
            ExpiringCpd::class,
            UpcomingCredentialReviews::class,
            RecentPlacements::class,
        ];
    }

    /**
     * @return int | array<string, ?int>
     */
    public function getHeaderWidgetsColumns(): int|array
    {
        return [
            'default' => 1,
            'md' => 2,
            'xl' => 2,
        ];
    }
}
