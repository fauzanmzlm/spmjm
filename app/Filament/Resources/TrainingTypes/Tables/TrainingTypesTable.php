<?php

namespace App\Filament\Resources\TrainingTypes\Tables;

use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrainingTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(Labels::titleCase('Kod'))->searchable(),
                TextColumn::make('name')->label(Labels::titleCase('Nama'))->searchable(),
                IconColumn::make('is_mandatory')->label(Labels::titleCase('Wajib'))->boolean(),
                TextColumn::make('validity_months')->label(Labels::titleCase('Bulan sah')),
                IconColumn::make('is_active')->label(Labels::titleCase('Aktif'))->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
