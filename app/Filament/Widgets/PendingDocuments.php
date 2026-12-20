<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Nurses\NurseResource;
use App\Models\NurseDocument;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class PendingDocuments extends TableWidget
{
    protected static ?int $sort = 8;

    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return ! auth()->user()?->isRole('nurse');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(Labels::titleCase('Dokumen menunggu pengesahan'))
            ->query(fn (): Builder => NurseDocument::query()
                ->with(['nurse.ward', 'documentType'])
                ->where('verification_status', 'pending')
                ->whereHas('nurse', fn (Builder $nurse): Builder => AccessScope::nurses($nurse, auth()->user()))
                ->latest())
            ->columns([
                TextColumn::make('nurse.name')->label(Labels::titleCase('Jururawat')),
                TextColumn::make('documentType.name')->label(Labels::titleCase('Dokumen')),
                TextColumn::make('nurse.ward.name')->label(Labels::titleCase('Wad'))->visibleFrom('md'),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->label('Lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (NurseDocument $record): ?string => $record->nurse
                        ? NurseResource::getUrl('view', ['record' => $record->nurse])
                        : null),
            ])
            ->emptyStateHeading('Tiada dokumen menunggu')
            ->paginated(false);
    }
}
