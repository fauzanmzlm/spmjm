<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Kelengkapan;
use App\Filament\Resources\ApprovalRequests\ApprovalRequestResource;
use App\Filament\Resources\NurseLicenses\NurseLicenseResource;
use App\Filament\Resources\Nurses\NurseResource;
use App\Models\ApprovalRequest;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\LicenseRules;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProfilingStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return ! auth()->user()?->isRole('nurse');
    }

    protected function getStats(): array
    {
        $nurses = AccessScope::nurses(
            Nurse::query()->with(['licenses.licenseType', 'currentPlacement', 'ward']),
            auth()->user()
        )->get();

        $total = $nurses->count();
        $active = $nurses->where('current_status', 'aktif')->count();
        $incomplete = $nurses->where('completeness_score', '<', 100)->count();
        $expiring = $nurses->filter(fn (Nurse $nurse): bool => LicenseRules::expiryBucket(LicenseRules::currentLicense($nurse)) !== null)->count();
        $pending = ApprovalRequest::query()
            ->where('status', 'pending')
            ->whereIn('nurse_id', $nurses->pluck('id'))
            ->count();
        $cannotPractice = $nurses->reject(fn (Nurse $nurse): bool => $nurse->canPractice())->count();

        $directoryUrl = NurseResource::canViewAny() ? NurseResource::getUrl() : null;

        return [
            Stat::make(Labels::titleCase('Jumlah jururawat'), (string) $total)
                ->description('Rekod dalam skop')
                ->icon(Heroicon::OutlinedUsers)
                ->url($directoryUrl),
            Stat::make(Labels::titleCase('Jururawat aktif'), (string) $active)
                ->description($total.' rekod dalam skop')
                ->color('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->url($directoryUrl),
            Stat::make(Labels::titleCase('Profil tidak lengkap'), (string) $incomplete)
                ->description('Kelengkapan di bawah 100%')
                ->color('warning')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->url(Kelengkapan::canAccess() ? Kelengkapan::getUrl() : null),
            Stat::make(Labels::titleCase('Lesen hampir luput'), (string) $expiring)
                ->description('APC atau TPC dalam 90 hari')
                ->color('danger')
                ->icon(Heroicon::OutlinedClock)
                ->url(NurseLicenseResource::canViewAny() ? NurseLicenseResource::getUrl() : null),
            Stat::make(Labels::titleCase('Menunggu pengesahan'), (string) $pending)
                ->description('Permintaan belum diputuskan')
                ->color('warning')
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->url(ApprovalRequestResource::canViewAny() ? ApprovalRequestResource::getUrl() : null),
            Stat::make(Labels::titleCase('Tidak boleh amal'), (string) $cannotPractice)
                ->description('Status, lesen, atau tatatertib')
                ->color('danger')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->url($directoryUrl),
        ];
    }
}
