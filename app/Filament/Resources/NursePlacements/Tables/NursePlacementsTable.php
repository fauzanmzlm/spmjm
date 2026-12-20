<?php

namespace App\Filament\Resources\NursePlacements\Tables;

use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NursePlacementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nurse.name')->label(Labels::titleCase('Jururawat'))->searchable(),
                TextColumn::make('ward.name')->label(Labels::titleCase('Wad')),
                TextColumn::make('start_date')->label(Labels::titleCase('Mula'))->date(),
                TextColumn::make('end_date')->label(Labels::titleCase('Tamat'))->date(),
                TextColumn::make('reason')->label(Labels::titleCase('Sebab')),
                IconColumn::make('is_current')->label(Labels::titleCase('Semasa'))->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('start_date', 'desc');
    }
}
