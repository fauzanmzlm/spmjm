<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Nurses\NurseResource;
use App\Models\NurseCpdRecord;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ExpiringCpd extends TableWidget
{
    protected static ?int $sort = 9;

    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return ! auth()->user()?->isRole('nurse');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(Labels::titleCase('CPD hampir luput'))
            ->query(fn (): Builder => NurseCpdRecord::query()
                ->with(['nurse.ward', 'trainingType'])
                ->whereNotNull('expires_at')
                ->whereDate('expires_at', '<=', now()->addDays(90))
                ->whereHas('nurse', fn (Builder $nurse): Builder => AccessScope::nurses($nurse, auth()->user()))
                ->orderBy('expires_at'))
            ->columns([
                TextColumn::make('nurse.name')->label(Labels::titleCase('Jururawat')),
                TextColumn::make('title')->label(Labels::titleCase('Latihan'))
                    ->description(fn (NurseCpdRecord $record): ?string => $record->trainingType?->name),
                TextColumn::make('expires_at')->label(Labels::titleCase('Luput'))->date()->visibleFrom('md'),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->label('Lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (NurseCpdRecord $record): ?string => $record->nurse
                        ? NurseResource::getUrl('view', ['record' => $record->nurse])
                        : null),
            ])
            ->emptyStateHeading('Tiada CPD hampir luput')
            ->paginated(false);
    }
}
