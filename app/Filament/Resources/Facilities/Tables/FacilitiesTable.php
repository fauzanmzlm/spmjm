<?php

namespace App\Filament\Resources\Facilities\Tables;

use App\Models\Facility;
use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FacilitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['state', 'parent']))
            ->columns([
                TextColumn::make('code')->label(Labels::titleCase('Kod'))->searchable(),
                TextColumn::make('name')->label(Labels::titleCase('Nama'))->searchable(),
                TextColumn::make('state.name')->label(Labels::titleCase('Negeri'))->sortable(),
                TextColumn::make('type')->label(Labels::titleCase('Jenis'))
                    ->formatStateUsing(fn (?string $state): string => Facility::typeLabel($state)),
                TextColumn::make('ownership')->label(Labels::titleCase('Pemilikan'))
                    ->formatStateUsing(fn (?string $state): string => Facility::ownershipLabel($state)),
                TextColumn::make('sector')->label(Labels::titleCase('Sektor'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Facility::sectorLabel($state)),
                TextColumn::make('hospital_category')->label(Labels::titleCase('Kategori'))
                    ->formatStateUsing(fn (?string $state): string => Facility::hospitalCategoryLabel($state))
                    ->toggleable(),
                TextColumn::make('parent.name')->label(Labels::titleCase('Induk'))->toggleable(),
                IconColumn::make('is_active')->label(Labels::titleCase('Aktif'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('state_id')->label(Labels::titleCase('Negeri'))
                    ->relationship('state', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ownership')->label(Labels::titleCase('Pemilikan'))->options(Facility::OWNERSHIPS),
                SelectFilter::make('type')->label(Labels::titleCase('Jenis'))->options(Facility::TYPES),
                SelectFilter::make('sector')->label(Labels::titleCase('Sektor'))->options(Facility::SECTORS),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
