<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ApprovalRequests\ApprovalRequestResource;
use App\Models\ApprovalRequest;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class PendingApprovals extends TableWidget
{
    protected static ?int $sort = 7;

    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return ! auth()->user()?->isRole('nurse');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(Labels::titleCase('Menunggu pengesahan'))
            ->query(fn (): Builder => ApprovalRequest::query()
                ->with(['nurse.ward', 'maker'])
                ->where('status', 'pending')
                ->whereHas('nurse', fn (Builder $nurse): Builder => AccessScope::nurses($nurse, auth()->user()))
                ->latest())
            ->columns([
                TextColumn::make('nurse.name')->label(Labels::titleCase('Jururawat')),
                TextColumn::make('request_type')->label(Labels::titleCase('Jenis'))
                    ->formatStateUsing(fn (?string $state): string => Labels::requestType($state)),
                TextColumn::make('maker.name')->label(Labels::titleCase('Pemohon'))->visibleFrom('md'),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->label('Lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (ApprovalRequest $record): string => ApprovalRequestResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Tiada permintaan menunggu')
            ->paginated(false);
    }
}
