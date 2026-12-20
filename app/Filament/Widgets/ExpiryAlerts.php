<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Nurses\NurseResource;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\LicenseRules;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ExpiryAlerts extends TableWidget
{
    protected static ?int $sort = 5;

    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return ! auth()->user()?->isRole('nurse');
    }

    public function table(Table $table): Table
    {
        $ids = AccessScope::nurses(Nurse::query()->with(['licenses.licenseType']), auth()->user())
            ->get()
            ->filter(fn (Nurse $nurse): bool => LicenseRules::expiryBucket(LicenseRules::currentLicense($nurse)) !== null)
            ->pluck('id');

        return $table
            ->heading(Labels::titleCase('Amaran luput APC / TPC'))
            ->query(fn (): Builder => Nurse::query()->with(['ward', 'licenses.licenseType'])->whereIn('id', $ids->all() ?: [0]))
            ->columns([
                TextColumn::make('name')->label(Labels::titleCase('Jururawat')),
                TextColumn::make('ward.name')->label(Labels::titleCase('Wad'))->visibleFrom('md'),
                TextColumn::make('license')->label(Labels::titleCase('Lesen'))->state(fn (Nurse $record): string => LicenseRules::statusLabel($record)),
            ])
            ->recordActions([
                Action::make('lihat')->label('Lihat')->icon(Heroicon::OutlinedEye)->url(fn (Nurse $record): string => NurseResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Tiada amaran luput')
            ->paginated(false);
    }
}
