<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Nurses\NurseResource;
use App\Models\NurseCredential;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class UpcomingCredentialReviews extends TableWidget
{
    protected static ?int $sort = 10;

    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return ! auth()->user()?->isRole('nurse');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(Labels::titleCase('Penilaian semula credentialing'))
            ->query(fn (): Builder => NurseCredential::query()
                ->with(['nurse.ward'])
                ->whereNotNull('reassessment_date')
                ->whereDate('reassessment_date', '<=', now()->addDays(90))
                ->whereHas('nurse', fn (Builder $nurse): Builder => AccessScope::nurses($nurse, auth()->user()))
                ->orderBy('reassessment_date'))
            ->columns([
                TextColumn::make('nurse.name')->label(Labels::titleCase('Jururawat')),
                TextColumn::make('procedure_name')->label(Labels::titleCase('Prosedur')),
                TextColumn::make('reassessment_date')->label(Labels::titleCase('Penilaian semula'))->date()->visibleFrom('md'),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->label('Lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (NurseCredential $record): ?string => $record->nurse
                        ? NurseResource::getUrl('view', ['record' => $record->nurse])
                        : null),
            ])
            ->emptyStateHeading('Tiada penilaian semula hampir tiba')
            ->paginated(false);
    }
}
