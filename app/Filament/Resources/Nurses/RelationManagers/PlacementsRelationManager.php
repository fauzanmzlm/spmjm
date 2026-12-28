<?php

namespace App\Filament\Resources\Nurses\RelationManagers;

use App\Filament\Resources\Nurses\RelationManagers\Concerns\ViewsNurseRelation;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PlacementsRelationManager extends RelationManager
{
    use ViewsNurseRelation;

    protected static string $relationship = 'placements';

    protected static ?string $title = 'Penempatan';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedMapPin;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('facility_id')->label(Labels::titleCase('Fasiliti'))->relationship('facility', 'name', fn (Builder $query): Builder => $query->kkm())->required(),
            Select::make('ward_id')->label(Labels::titleCase('Wad'))->relationship('ward', 'name')->required(),
            Select::make('supervisor_id')->label(Labels::titleCase('Penyelia'))->relationship('supervisor', 'name')->searchable(),
            DatePicker::make('start_date')->label(Labels::titleCase('Mula'))->required(),
            DatePicker::make('end_date')->label(Labels::titleCase('Tamat')),
            TextInput::make('reason')->label(Labels::titleCase('Sebab')),
            TagsInput::make('skill_mix_tags')->label(Labels::titleCase('Skill-mix')),
            Toggle::make('is_current')->label(Labels::titleCase('Penempatan semasa')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['facility', 'ward']))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('facility.name')
                    ->label(Labels::titleCase('Fasiliti'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('ward.name')
                    ->label(Labels::titleCase('Wad'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('start_date')
                    ->label(Labels::titleCase('Mula'))
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('end_date')
                    ->label(Labels::titleCase('Tamat'))
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('reason')
                    ->label(Labels::titleCase('Sebab'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('is_current')
                    ->label(Labels::titleCase('Semasa'))
                    ->boolean()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('facility_id')
                    ->label(Labels::titleCase('Fasiliti'))
                    ->relationship('facility', 'name', fn (Builder $query): Builder => $query->kkm()),
                SelectFilter::make('ward_id')
                    ->label(Labels::titleCase('Wad'))
                    ->relationship('ward', 'name'),
                SelectFilter::make('is_current')
                    ->label(Labels::titleCase('Semasa'))
                    ->options([
                        '1' => 'Ya',
                        '0' => 'Tidak',
                    ])
                    ->query(function (Builder $query, array $data): void {
                        $value = $data['value'] ?? null;

                        if ($value === '1') {
                            $query->where('is_current', true);
                        }

                        if ($value === '0') {
                            $query->where('is_current', false);
                        }
                    }),
            ])
            ->defaultSort('start_date', 'desc')
            ->emptyStateHeading('Tiada rekod penempatan.')
            ->headerActions([
                CreateAction::make()->visible(fn (): bool => AccessScope::canManageRecords(auth()->user())),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (): bool => AccessScope::canManageRecords(auth()->user())),
            ]);
    }
}
