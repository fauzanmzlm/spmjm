<?php

namespace App\Filament\Resources\Nurses\RelationManagers;

use App\Filament\Resources\Nurses\RelationManagers\Concerns\ViewsNurseRelation;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\SyncMyCpdRecords;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CpdRecordsRelationManager extends RelationManager
{
    use ViewsNurseRelation;

    protected static string $relationship = 'cpdRecords';

    protected static ?string $title = 'Continuing Professional Development (CPD)';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedClipboardDocumentList;

    protected static bool $isLazy = false;

    public function table(Table $table): Table
    {
        return $table
            ->description('Rekod latihan dan mata CPD yang diambil daripada myCPD.')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('trainingType'))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('title')
                    ->label(Labels::titleCase('Latihan'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('trainingType.name')
                    ->label(Labels::titleCase('Jenis'))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('hours')
                    ->label(Labels::titleCase('Jam'))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('expires_at')
                    ->label(Labels::titleCase('Luput'))
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(Labels::titleCase('Status'))
                    ->badge()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('training_type_id')
                    ->label(Labels::titleCase('Jenis'))
                    ->relationship('trainingType', 'name'),
                SelectFilter::make('status')
                    ->label(Labels::titleCase('Status'))
                    ->options([
                        'sah' => 'Sah',
                        'luput' => 'Luput',
                    ]),
            ])
            ->defaultSort('expires_at', 'desc')
            ->emptyStateHeading('Tiada rekod CPD.')
            ->headerActions([
                Action::make('semakMyCpd')
                    ->label('Semak myCPD')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (): bool => AccessScope::canManageRecords(auth()->user()))
                    ->authorize(fn (): bool => AccessScope::canManageRecords(auth()->user()))
                    ->action(function (SyncMyCpdRecords $sync): void {
                        abort_unless(AccessScope::canManageRecords(auth()->user()), 403);

                        $nurse = $this->getOwnerRecord();
                        abort_unless($nurse instanceof Nurse && AccessScope::canViewNurse(auth()->user(), $nurse), 403);

                        $result = $sync->handle($nurse);
                        $this->resetTable();

                        Notification::make()
                            ->title('Semakan myCPD selesai.')
                            ->body($result['stored_count'].' rekod CPD dikemas kini.')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
