<?php

namespace App\Filament\Resources\StudyModes\Tables;

use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudyModesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label(Labels::titleCase('ID'))->sortable(),
                TextColumn::make('code')->label(Labels::titleCase('Kod'))->searchable(),
                TextColumn::make('name')->label(Labels::titleCase('Nama'))->searchable(),
                IconColumn::make('is_active')->label(Labels::titleCase('Aktif'))->boolean(),
            ])
            ->defaultSort('id')
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
