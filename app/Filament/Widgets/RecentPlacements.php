<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Nurses\NurseResource;
use App\Models\NursePlacement;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentPlacements extends TableWidget
{
    protected static ?int $sort = 11;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return ! auth()->user()?->isRole('nurse');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(Labels::titleCase('Penempatan terkini'))
            ->query(fn (): Builder => NursePlacement::query()
                ->with(['nurse', 'ward'])
                ->whereHas('nurse', fn (Builder $nurse): Builder => AccessScope::nurses($nurse, auth()->user()))
                ->latest('start_date')
                ->limit(8))
            ->columns([
                TextColumn::make('nurse.name')->label(Labels::titleCase('Jururawat')),
                TextColumn::make('ward.name')->label(Labels::titleCase('Wad')),
                TextColumn::make('start_date')->label(Labels::titleCase('Mula'))->date()->visibleFrom('md'),
                TextColumn::make('reason')->label(Labels::titleCase('Sebab'))->limit(24)->visibleFrom('md'),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->label('Lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (NursePlacement $record): ?string => $record->nurse
                        ? NurseResource::getUrl('view', ['record' => $record->nurse])
                        : null),
            ])
            ->emptyStateHeading('Tiada penempatan terkini')
            ->paginated(false);
    }
}
