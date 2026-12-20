<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Nurses\NurseResource;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class IncompleteProfiles extends TableWidget
{
    protected static ?int $sort = 6;

    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return ! auth()->user()?->isRole('nurse');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(Labels::titleCase('Profil tidak lengkap'))
            ->query(fn (): Builder => AccessScope::nurses(
                Nurse::query()->with('ward')->where('completeness_score', '<', 100),
                auth()->user()
            ))
            ->columns([
                TextColumn::make('name')->label(Labels::titleCase('Jururawat')),
                TextColumn::make('ward.name')->label(Labels::titleCase('Wad'))->visibleFrom('md'),
                TextColumn::make('completeness_score')->label(Labels::titleCase('Kelengkapan'))->suffix('%'),
            ])
            ->recordActions([
                Action::make('lihat')->label('Lihat')->icon(Heroicon::OutlinedEye)->url(fn (Nurse $record): string => NurseResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Tiada profil tidak lengkap')
            ->paginated(false);
    }
}
