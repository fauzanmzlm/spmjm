<?php

namespace App\Filament\Resources\Grades\Tables;

use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GradesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('serviceScheme.name')->label(Labels::titleCase('Skim Perkhidmatan'))->searchable()->sortable(),
                TextColumn::make('code')->label(Labels::titleCase('Kod'))->searchable(),
                TextColumn::make('ssm_code')->label(Labels::titleCase('Kod SSM'))->searchable(),
                TextColumn::make('sspa_code')->label(Labels::titleCase('Kod SSPA'))->searchable(),
                TextColumn::make('name')->label(Labels::titleCase('Nama'))->searchable(),
                IconColumn::make('is_active')->label(Labels::titleCase('Aktif'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('service_scheme_id')
                    ->label(Labels::titleCase('Skim Perkhidmatan'))
                    ->relationship('serviceScheme', 'name'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
