<?php

namespace App\Filament\Resources\DocumentTypes\Tables;

use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DocumentTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(Labels::titleCase('Kod')),
                TextColumn::make('name')->label(Labels::titleCase('Nama')),
                IconColumn::make('is_sensitive')->label(Labels::titleCase('Sensitif'))->boolean(),
                IconColumn::make('is_active')->label(Labels::titleCase('Aktif'))->boolean(),
            ])
            ->defaultSort('id')
            ->defaultPaginationPageOption(25)
            ->recordActions([EditAction::make()]);
    }
}
