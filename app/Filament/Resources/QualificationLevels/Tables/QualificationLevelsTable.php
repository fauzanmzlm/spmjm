<?php

namespace App\Filament\Resources\QualificationLevels\Tables;

use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class QualificationLevelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(Labels::titleCase('Kod'))->searchable(),
                TextColumn::make('name')->label(Labels::titleCase('Nama'))->searchable(),
                TextColumn::make('sort_order')->label(Labels::titleCase('Susunan'))->sortable(),
                IconColumn::make('is_active')->label(Labels::titleCase('Aktif'))->boolean(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
