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

class CredentialsRelationManager extends RelationManager
{
    use ViewsNurseRelation;

    protected static string $relationship = 'credentials';

    protected static ?string $title = 'Credentialing';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedShieldCheck;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('procedure_name')->label(Labels::titleCase('Prosedur / unit'))->required(),
            Select::make('specialization_id')->label(Labels::titleCase('Pos Basik'))->relationship('specialization', 'name'),
            Select::make('ward_id')->label(Labels::titleCase('Wad'))->relationship('ward', 'name'),
            Select::make('privilege_level')->label(Labels::titleCase('Tahap'))->options([
                'supervised' => 'Diselia',
                'independent' => 'Bebas',
            ]),
            DatePicker::make('granted_at')->label(Labels::titleCase('Diberi')),
            DatePicker::make('reassessment_date')->label(Labels::titleCase('Penilaian semula')),
            Select::make('status')->label(Labels::titleCase('Status'))->options(['aktif' => 'Aktif', 'tamat' => 'Tamat']),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('ward'))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('procedure_name')
                    ->label(Labels::titleCase('Prosedur'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('privilege_level')
                    ->label(Labels::titleCase('Tahap'))
                    ->formatStateUsing(fn (?string $state): string => Labels::privilege($state))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('ward.name')
                    ->label(Labels::titleCase('Wad'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('reassessment_date')
                    ->label(Labels::titleCase('Penilaian semula'))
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
                SelectFilter::make('privilege_level')
                    ->label(Labels::titleCase('Tahap'))
                    ->options([
                        'supervised' => 'Diselia',
                        'independent' => 'Bebas',
                    ]),
                SelectFilter::make('ward_id')
                    ->label(Labels::titleCase('Wad'))
                    ->relationship('ward', 'name'),
                SelectFilter::make('status')
                    ->label(Labels::titleCase('Status'))
                    ->options([
                        'aktif' => 'Aktif',
                        'tamat' => 'Tamat',
                    ]),
            ])
            ->defaultSort('reassessment_date', 'desc')
            ->emptyStateHeading('Tiada rekod credentialing.')
            ->headerActions([
                CreateAction::make()->visible(fn (): bool => AccessScope::canManageRecords(auth()->user())),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (): bool => AccessScope::canManageRecords(auth()->user())),
            ]);
    }
}
