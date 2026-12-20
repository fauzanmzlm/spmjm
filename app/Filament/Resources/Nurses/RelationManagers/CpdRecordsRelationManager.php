<?php

namespace App\Filament\Resources\Nurses\RelationManagers;

use App\Filament\Resources\Nurses\RelationManagers\Concerns\ViewsNurseRelation;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CpdRecordsRelationManager extends RelationManager
{
    use ViewsNurseRelation;

    protected static string $relationship = 'cpdRecords';

    protected static ?string $title = 'CPD';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedClipboardDocumentList;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('training_type_id')->label(Labels::titleCase('Jenis latihan'))->relationship('trainingType', 'name'),
            TextInput::make('title')->label(Labels::titleCase('Tajuk'))->required(),
            TextInput::make('hours')->label(Labels::titleCase('Jam'))->numeric()->required(),
            DatePicker::make('completed_at')->label(Labels::titleCase('Selesai')),
            DatePicker::make('expires_at')->label(Labels::titleCase('Luput')),
            Select::make('status')->label(Labels::titleCase('Status'))->options(['sah' => 'Sah', 'luput' => 'Luput']),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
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
                CreateAction::make()->visible(fn (): bool => AccessScope::canManageRecords(auth()->user())),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (): bool => AccessScope::canManageRecords(auth()->user())),
            ]);
    }
}
