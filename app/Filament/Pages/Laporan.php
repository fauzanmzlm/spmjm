<?php

namespace App\Filament\Pages;

use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\LicenseRules;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Laporan extends Page
{
    protected string $view = 'filament.pages.laporan';

    protected static ?string $navigationLabel = 'Laporan & Eksport';

    protected static ?string $title = 'Laporan & Eksport';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return AccessScope::canExport(auth()->user());
    }

    public function getSummary(): array
    {
        $nurses = AccessScope::nurses(Nurse::query()->with(['licenses.licenseType', 'ward', 'cpdRecords', 'currentPlacement.ward']), auth()->user())->get();

        return [
            'total' => $nurses->count(),
            'aktif' => $nurses->where('current_status', 'aktif')->count(),
            'tpc' => $nurses->where('requires_tpc', true)->count(),
            'expiring' => $nurses->filter(fn (Nurse $nurse) => LicenseRules::expiryBucket(LicenseRules::currentLicense($nurse)) !== null)->count(),
            'incomplete' => $nurses->where('completeness_score', '<', 100)->count(),
            'nurses' => $nurses,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')
                ->label(Labels::titleCase('Muat turun pek PDF'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->url(route('reports.accreditation'))
                ->openUrlInNewTab(),
            Action::make('csv')
                ->label('Eksport CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->url(route('reports.csv'))
                ->openUrlInNewTab(),
        ];
    }
}
